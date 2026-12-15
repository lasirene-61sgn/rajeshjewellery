<?php

namespace App\Http\Controllers\Admin;

use App\Exports\CraftsmanAllExport;
use App\Exports\WorkOrdersExport;
use App\Http\Controllers\Controller;
use App\Models\Craftsman;
use App\Models\DesignCode;
use App\Models\WorkOrder;
use App\Services\FirebaseNotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Http\UploadedFile;

class WorkOrderController extends Controller
{


    /**
     * Process, enhance resolution, stamp seal, and save jewelry design image.
     */
    protected function processAndSaveDesignImage(UploadedFile $file, string $referenceNo = '', string $sealValue = '', bool $isReorder = false): string
    {
        $filePath = $file->getRealPath();
        $info = @getimagesize($filePath);
        $mime = $info['mime'] ?? 'image/jpeg';
        $origW = $info[0] ?? 0;
        $origH = $info[1] ?? 0;

        $src = match ($mime) {
            'image/png' => @imagecreatefrompng($filePath),
            'image/webp' => @imagecreatefromwebp($filePath),
            default => @imagecreatefromjpeg($filePath)
        };

        if (! $src || $origW === 0 || $origH === 0) {
            return $file->store('work_orders', 'public');
        }

        // 1. UPSCALE FOR A4 PRINT: Ensure width is at least 1800px (standard crisp print size)
        $targetW = max($origW, 1800);
        $targetH = (int) round(($origH / $origW) * $targetW);

        $canvas = imagecreatetruecolor($targetW, $targetH);

        // Retain PNG/WebP transparency if present
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $white);
        }

        // High quality resample
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
        imagedestroy($src);

        // 2. ENHANCE / SHARPEN: Apply unsharp convolution matrix for crisp jewelry contours
        $sharpenMatrix = [
            [-1, -1, -1],
            [-1, 16, -1],
            [-1, -1, -1]
        ];
        $divisor = 8;
        $offset = 0;
        imageconvolution($canvas, $sharpenMatrix, $divisor, $offset);

        // 3. APPLY 916 SEAL (if ESO in reference or seal requested)
        $hasSeal = stripos($referenceNo, 'ESO') !== false || ! empty($sealValue);
        if ($hasSeal) {
            $x = 40;
            $y = 40;
            $text = ' 916 SEAL ';
            $scale = 4; // Scaled up proportionally for 1800px+ high-res image

            $font = 5;
            $fontWidth = imagefontwidth($font);
            $fontHeight = imagefontheight($font);

            $textW = strlen($text) * $fontWidth;
            $textH = $fontHeight;

            $scaledW = $textW * $scale;
            $scaledH = $textH * $scale;

            $smallImg = imagecreatetruecolor($textW, $textH);
            $bgColorSmall = imagecolorallocate($smallImg, 245, 158, 11);
            $textColorSmall = imagecolorallocate($smallImg, 255, 255, 255);

            imagefill($smallImg, 0, 0, $bgColorSmall);
            imagestring($smallImg, $font, 0, 0, $text, $textColorSmall);

            $padding = 15;
            $bgColor = imagecolorallocate($canvas, 245, 158, 11);
            imagefilledrectangle($canvas, $x - $padding, $y - $padding, $x + $scaledW + $padding, $y + $scaledH + $padding, $bgColor);

            imagecopyresampled($canvas, $smallImg, $x, $y, 0, 0, $scaledW, $scaledH, $textW, $textH);
            imagedestroy($smallImg);
        }

        // 3.5. APPLY REORDER STAMP (if returned order / reorder)
        if ($isReorder) {
            $sealOffset = $hasSeal ? ((strlen(' 916 SEAL ') * imagefontwidth(5) * 4) + 60) : 0;
            $x = 40 + $sealOffset;
            $y = 40;
            $text = ' REORDER ';
            $scale = 4;

            $font = 5;
            $fontWidth = imagefontwidth($font);
            $fontHeight = imagefontheight($font);

            $textW = strlen($text) * $fontWidth;
            $textH = $fontHeight;

            $scaledW = $textW * $scale;
            $scaledH = $textH * $scale;

            $smallImg = imagecreatetruecolor($textW, $textH);
            $bgColorSmall = imagecolorallocate($smallImg, 220, 38, 38);
            $textColorSmall = imagecolorallocate($smallImg, 255, 255, 255);

            imagefill($smallImg, 0, 0, $bgColorSmall);
            imagestring($smallImg, $font, 0, 0, $text, $textColorSmall);

            $padding = 15;
            $bgColor = imagecolorallocate($canvas, 220, 38, 38);
            imagefilledrectangle($canvas, $x - $padding, $y - $padding, $x + $scaledW + $padding, $y + $scaledH + $padding, $bgColor);

            imagecopyresampled($canvas, $smallImg, $x, $y, 0, 0, $scaledW, $scaledH, $textW, $textH);
            imagedestroy($smallImg);
        }

        // 4. SAVE AT HIGH PRINT QUALITY (95% quality)
        $filename = 'work_orders/' . uniqid() . '.jpg';
        ob_start();
        imagejpeg($canvas, null, 95);
        $imageData = ob_get_clean();
        imagedestroy($canvas);

        Storage::disk('public')->put($filename, $imageData);

        return $filename;
    }


    public function index(Request $request): View
    {
        $currentTab = $request->query('tab', 'all');
        $perPage = (int) $request->query('per_page', 15);
        $allowedPerPage = [10, 15, 25, 50, 100];
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 15;
        }

        $query = WorkOrder::with('craftsman')->orderBy('created_at', 'desc')->orderBy('id', 'desc');

        // 1. Search & Multi-Ref Query
        if ($request->filled('search')) {
            $this->applySearchFilter($query, $request->search);
        }

        if ($request->filled('reference_no')) {
            $this->applyRefNoFilter($query, $request->reference_no);
        }

        // 2. Dropdown Filters
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('subcategory')) {
            $query->where('subcategory', $request->subcategory);
        }

        if ($request->filled('craftsman_id')) {
            $craftsmanId = $request->craftsman_id;
            $query->where(function ($q) use ($craftsmanId) {
                $q->where('craftsman_id', $craftsmanId)
                    ->orWhereExists(function ($sub) use ($craftsmanId) {
                        $sub->select(DB::raw(1))
                            ->from('design_codes')
                            ->join('craftsman_design_code', 'design_codes.id', '=', 'craftsman_design_code.design_code_id')
                            ->whereColumn('design_codes.code', 'work_orders.design_code')
                            ->where('craftsman_design_code.craftsman_id', $craftsmanId);
                    });
            });
        }

        if ($request->filled('design_code')) {
            $query->where('design_code', $request->design_code);
        }

        if ($request->filled('product_name')) {
            $query->where('product_name', $request->product_name);
        }

        $selectedOrderTypes = $request->input('order_type');
        if (! empty($selectedOrderTypes)) {
            if (is_string($selectedOrderTypes)) {
                $selectedOrderTypes = array_values(array_filter(array_map('trim', explode(',', $selectedOrderTypes))));
            } elseif (is_array($selectedOrderTypes)) {
                $selectedOrderTypes = array_values(array_filter(array_map('trim', $selectedOrderTypes)));
            } else {
                $selectedOrderTypes = [];
            }
            if (! empty($selectedOrderTypes)) {
                $this->applyOrderTypeFilter($query, $selectedOrderTypes);
            }
        } else {
            $selectedOrderTypes = [];
        }

        if ($request->filled('nickname')) {
            $nickFilter = trim($request->nickname);
            $query->where(function ($q) use ($nickFilter) {
                $q->where('design_nickname', $nickFilter)
                    ->orWhereExists(function ($sub) use ($nickFilter) {
                        $sub->select(DB::raw(1))
                            ->from('design_codes')
                            ->whereColumn('design_codes.code', 'work_orders.design_code')
                            ->where('design_codes.nickname', $nickFilter);
                    });
            });
        }

        // 3. Date Filters (Filtered by Created Date)
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // Clone the query with all search/dropdown filters applied BEFORE applying the status tab filter
        $baseQuery = clone $query;

        // 4. Tab Status Filtering
        $this->applyTabStatusFilter($query, $currentTab);

        // Tab Badges Counts
        $counts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'allocated' => (clone $baseQuery)->where('status', 'allocated')->count(),
            'in_process' => (clone $baseQuery)->where('status', 'in_process')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
            'partially_completed' => (clone $baseQuery)->where('status', 'partially_completed')->count(),
            'returned' => (clone $baseQuery)->where('status', 'returned')->count(),
            'for_approval' => (clone $baseQuery)->where('status', 'for_approval')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
            'overdue' => (clone $baseQuery)->where('status', '!=', 'completed')->whereDate('due_date', '<', Carbon::today())->count(),
        ];

        $categories = WorkOrder::whereNotNull('category')->where('category', '!=', '')->distinct()->pluck('category')->sort()->values();
        $subcategories = WorkOrder::whereNotNull('subcategory')->where('subcategory', '!=', '')->distinct()->pluck('subcategory')->sort()->values();
        $nicknames = DesignCode::whereNotNull('nickname')->where('nickname', '!=', '')->whereColumn('nickname', '!=', 'code')->orderBy('nickname')->pluck('nickname')->unique()->values();
        $orderTypes = WorkOrder::whereNotNull('order_type')->where('order_type', '!=', '')->distinct()->pluck('order_type');
        if (! $orderTypes->contains(fn($val) => strcasecmp($val, 'ESO') === 0)) {
            $orderTypes->push('ESO');
        }
        if (! $orderTypes->contains(fn($val) => strcasecmp($val, 'Returned') === 0)) {
            $orderTypes->push('Returned');
        }
        $orderTypes = $orderTypes->sort()->values();
        $craftsmen = Craftsman::orderBy('name')->get();
        $designCodes = DesignCode::with('craftsmen')->orderBy('code')->get();
        $productNames = WorkOrder::whereNotNull('product_name')->where('product_name', '!=', '')->distinct()->pluck('product_name')->sort()->values();

        $workOrders = $query->paginate($perPage)->withQueryString();

        session(['admin_work_orders_url' => request()->fullUrl()]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'role'    => 'admin',
                'data'    => [
                    'work_orders'          => $workOrders,
                    'counts'               => $counts,
                    'current_tab'          => $currentTab,
                    'categories'           => $categories,
                    'subcategories'        => $subcategories,
                    'nicknames'            => $nicknames,
                    'order_types'          => $orderTypes,
                    'selected_order_types' => $selectedOrderTypes,
                    'craftsmen'            => $craftsmen,
                    'design_codes'         => $designCodes,
                    'product_names'        => $productNames,
                ],
            ]);
        }

        return view('admin.work_orders.index', compact(
            'workOrders',
            'counts',
            'currentTab',
            'perPage',
            'allowedPerPage',
            'categories',
            'subcategories',
            'nicknames',
            'orderTypes',
            'selectedOrderTypes',
            'craftsmen',
            'designCodes',
            'productNames'
        ));
    }

    public function create(): View
    {
        $designCodes = DesignCode::orderBy('code')->get();

        return view('admin.work_orders.create', compact('designCodes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:100'],
            'product_name' => ['required', 'string', 'max:255'],
            'design_code' => ['required', 'string', 'max:50'],
            'design_nickname' => ['nullable', 'string', 'max:255'],
            'unit_type' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'screw_type' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:100'],
            'subcategory' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable', 'string', 'max:50'],
            'length' => ['nullable', 'string', 'max:50'],
            'rhodium_polish' => ['nullable', 'boolean'],
            'hallmark_purity' => ['required', 'string'],
            'seal' => ['nullable', 'string', 'max:50'],
            'target_weight' => ['required', 'numeric', 'min:0.001'],
            'due_date' => ['required', 'date'],
            'job_type' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'design_image' => ['nullable', 'image', 'max:4096'],
            'order_type' => ['nullable', 'string'],
        ]);

        if (stripos($validated['reference_no'] ?? '', 'ESO') !== false && empty($validated['seal'])) {
            $validated['seal'] = '916';
        }

        // Enhanced Image Processing
        if ($request->hasFile('design_image')) {
            $validated['design_image'] = $this->processAndSaveDesignImage(
                $request->file('design_image'),
                $validated['reference_no'] ?? '',
                $validated['seal'] ?? '',
                false
            );
        }

        $year = date('Y');
        $lastOrder = WorkOrder::whereYear('created_at', $year)->latest('id')->first();
        $nextNumber = $lastOrder ? ((int) substr($lastOrder->work_order_no, -4)) + 1 : 1;
        $validated['work_order_no'] = 'WO-' . $year . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        $validated['status'] = 'pending';

        // Auto-assign craftsman if design code is already linked to one
        if (! empty($validated['design_code'])) {
            $designCodeStr = trim($validated['design_code']);
            $designCodeModel = DesignCode::with('craftsmen')->where('code', $designCodeStr)->first();

            if ($designCodeModel) {
                // If the design code has an image, copy it if the work order doesn't have one
                if (empty($validated['design_image']) && $designCodeModel->image) {
                    $validated['design_image'] = $designCodeModel->image;
                }
            }

            DesignCode::firstOrCreate(
                ['code' => $designCodeStr],
                ['nickname' => $validated['design_nickname'] ?? null]
            );
        }

        $workOrder = WorkOrder::create($validated);

        $workOrder->logActivity(
            action: 'created',
            note: "Work order created with quantity {$workOrder->quantity} {$workOrder->unit_type}, target weight " . number_format($workOrder->target_weight, 3) . "g.",
            details: [
                'work_order_no' => $workOrder->work_order_no,
                'reference_no' => $workOrder->reference_no,
                'quantity' => $workOrder->quantity,
                'unit_type' => $workOrder->unit_type,
                'target_weight' => $workOrder->target_weight,
                'due_date' => optional($workOrder->due_date)->format('Y-m-d'),
            ]
        );

        $backUrl = session('admin_work_orders_url', route('admin.work_orders.index'));

        return redirect($backUrl)->with('success', 'Work order created successfully and auto-allocated if mapped.');
    }

    public function show(Request $request, WorkOrder $workOrder): View
    {
        $this->checkAndLogOverdue($workOrder);

        $workOrder->load(['craftsman', 'logs' => function ($q) {
            $q->orderBy('created_at', 'asc')->orderBy('id', 'asc');
        }]);

        $backUrl = session('admin_work_orders_url', route('admin.work_orders.index'));

        return view('admin.work_orders.show', compact('workOrder', 'backUrl'));
    }

    protected function checkAndLogOverdue(WorkOrder $workOrder): void
    {
        if ($workOrder->status === 'completed') {
            return;
        }

        $today = Carbon::today('Asia/Kolkata');
        $effectiveDueDate = $workOrder->return_due_date ?? $workOrder->due_date;

        if ($effectiveDueDate && Carbon::parse($effectiveDueDate)->lt($today)) {
            $dueDateStr = Carbon::parse($effectiveDueDate)->format('Y-m-d');
            $alreadyLogged = $workOrder->logs()
                ->where('action', 'overdue')
                ->where('details->due_date', $dueDateStr)
                ->exists();

            if (!$alreadyLogged) {
                $workOrder->logActivity(
                    action: 'overdue',
                    note: "Work order became overdue. (Due date was " . Carbon::parse($effectiveDueDate)->format('d M Y') . ").",
                    details: [
                        'due_date' => $dueDateStr,
                        'is_return_due_date' => !empty($workOrder->return_due_date),
                    ],
                    actorType: 'system',
                    actorName: 'System'
                );
            }
        }
    }

    public function edit(Request $request, WorkOrder $workOrder): View
    {
        $designCodes = DesignCode::orderBy('code')->get();
        $backUrl = session('admin_work_orders_url', route('admin.work_orders.index'));

        return view('admin.work_orders.edit', compact('workOrder', 'designCodes', 'backUrl'));
    }

    public function update(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $validated = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:100'],
            'product_name' => ['required', 'string', 'max:255'],
            'design_code' => ['required', 'string', 'max:50'],
            'design_nickname' => ['nullable', 'string', 'max:255'],
            'unit_type' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'completed_quantity' => ['nullable', 'integer', 'min:0'],
            'screw_type' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:100'],
            'subcategory' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable', 'string', 'max:50'],
            'length' => ['nullable', 'string', 'max:50'],
            'rhodium_polish' => ['nullable', 'boolean'],
            'hallmark_purity' => ['required', 'string'],
            'seal' => ['nullable', 'string', 'max:50'],
            'target_weight' => ['required', 'numeric', 'min:0.001'],
            'due_date' => ['required', 'date'],
            'job_type' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string'],
            'design_image' => ['nullable', 'image', 'max:4096'],
            'order_type' => ['nullable', 'string'],
        ]);

        if (stripos($validated['reference_no'] ?? '', 'ESO') !== false && empty($validated['seal'])) {
            $validated['seal'] = '916';
        }

        // Enhanced Image Processing
        if ($request->hasFile('design_image')) {
            if ($workOrder->design_image) {
                Storage::disk('public')->delete($workOrder->design_image);
            }

            $validated['design_image'] = $this->processAndSaveDesignImage(
                $request->file('design_image'),
                $validated['reference_no'] ?? '',
                $validated['seal'] ?? '',
                $workOrder->is_reorder || $workOrder->status === 'returned' || ($workOrder->return_count ?? 0) > 0
            );
        }

        $validated['rhodium_polish'] = $request->boolean('rhodium_polish');

        if (! empty($validated['design_code'])) {
            $designCodeStr = trim($validated['design_code']);
            $existingDesign = DesignCode::where('code', $designCodeStr)->first();

            if (empty($validated['design_nickname'] ?? null) && $existingDesign && $existingDesign->nickname && $existingDesign->nickname !== $existingDesign->code) {
                $validated['design_nickname'] = $existingDesign->nickname;
            }

            DesignCode::firstOrCreate(
                ['code' => $designCodeStr],
                ['nickname' => $validated['design_nickname'] ?? null]
            );
        }

        if ($request->has('completed_quantity')) {
            $completed = (int) $request->completed_quantity;
            $totalQty = (int) ($validated['quantity'] ?? $workOrder->quantity);
            $validated['completed_quantity'] = $completed;
            if ($completed >= $totalQty && $totalQty > 0) {
                $validated['status'] = 'completed';
                $validated['approved_at'] = Carbon::now();
            } elseif ($completed > 0) {
                $validated['status'] = 'partially_completed';
            }
        }

        $workOrder->update($validated);

        $backUrl = session('admin_work_orders_url', route('admin.work_orders.index'));

        return redirect($backUrl)->with('success', 'Work order updated successfully.');
    }

    public function allocate(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $request->validate([
            'craftsman_id' => ['required', 'exists:craftsmen,id'],
            'due_date'     => ['nullable', 'date'],
        ]);

        $isReallocate = $workOrder->status === 'rejected';
        $craftsmanId = (int) $request->craftsman_id;
        $isDifferentCraftsman = (int) $workOrder->craftsman_id !== $craftsmanId;
        $serialNo = $workOrder->craftsman_serial_no;

        if ($isDifferentCraftsman || empty($serialNo)) {
            $serialNo = WorkOrder::getNextCraftsmanSerialNo($craftsmanId);
        }

        $updateData = [
            'craftsman_id'        => $craftsmanId,
            'craftsman_serial_no' => $serialNo,
            'status'              => 'allocated',
            'reject_reason'       => null,
            'allocated_at'        => Carbon::now(),
        ];

        if ($request->filled('due_date')) {
            $updateData['due_date'] = $request->due_date;
        }

        $workOrder->update($updateData);

        $craftsman = Craftsman::find($request->craftsman_id);
        $action = $isReallocate ? 'reallocated' : 'allocated';
        $workOrder->logActivity(
            action: $action,
            note: ($isReallocate ? 'Reallocated' : 'Allocated') . " to Craftsman: {$craftsman?->name} (S.No: #{$serialNo})" . ($request->filled('due_date') ? " (Due Date: " . Carbon::parse($request->due_date)->format('d M Y') . ")" : ""),
            details: [
                'craftsman_id'        => $craftsman?->id,
                'craftsman_name'      => $craftsman?->name,
                'craftsman_serial_no' => $serialNo,
                'due_date'            => $request->due_date ?? optional($workOrder->due_date)->format('Y-m-d'),
            ]
        );

        if ($craftsman) {
            app(FirebaseNotificationService::class)->notifyWorkOrderAllocated($workOrder, $isReallocate);
        }

        $msg = $isReallocate
            ? "Order {$workOrder->work_order_no} reallocated to craftsman successfully (S.No: #{$serialNo})."
            : "Order {$workOrder->work_order_no} allocated to craftsman (S.No: #{$serialNo}).";

        return back()->with('success', $msg);
    }

    public function reallocate(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        return $this->allocate($request, $workOrder);
    }

    public function bulkAllocate(Request $request): RedirectResponse
    {
        $request->validate([
            'order_ids' => ['required', 'array'],
            'order_ids.*' => ['exists:work_orders,id'],
            'craftsman_id' => ['required', 'exists:craftsmen,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        $craftsman = Craftsman::find($request->craftsman_id);
        $craftsmanId = (int) $request->craftsman_id;
        $orders = WorkOrder::whereIn('id', $request->order_ids)->get();

        $currentMax = (int) WorkOrder::where('craftsman_id', $craftsmanId)->max('craftsman_serial_no');

        foreach ($orders as $workOrder) {
            $isDifferentCraftsman = (int) $workOrder->craftsman_id !== $craftsmanId;
            $serialNo = $workOrder->craftsman_serial_no;

            if ($isDifferentCraftsman || empty($serialNo)) {
                $currentMax++;
                $serialNo = $currentMax;
            }

            $updateData = [
                'craftsman_id'        => $craftsmanId,
                'craftsman_serial_no' => $serialNo,
                'status'              => 'allocated',
                'reject_reason'       => null,
                'allocated_at'        => Carbon::now(),
            ];

            if ($request->filled('due_date')) {
                $updateData['due_date'] = $request->due_date;
            }

            $workOrder->update($updateData);

            $workOrder->logActivity(
                action: 'allocated',
                note: "Allocated to Craftsman: {$craftsman?->name} via Bulk Action (S.No: #{$serialNo})" . ($request->filled('due_date') ? " (Due Date: " . Carbon::parse($request->due_date)->format('d M Y') . ")" : ""),
                details: [
                    'craftsman_id'        => $craftsman?->id,
                    'craftsman_name'      => $craftsman?->name,
                    'craftsman_serial_no' => $serialNo,
                    'due_date'            => $request->due_date ?? optional($workOrder->due_date)->format('Y-m-d'),
                ]
            );
        }

        if ($craftsman && $orders->isNotEmpty()) {
            app(FirebaseNotificationService::class)->notifyBulkWorkOrdersAllocated($craftsman->id, $orders->count(), 'bulk');
        }

        return back()->with('success', count($request->order_ids) . ' work orders successfully allocated.');
    }

    public function bulkReject(Request $request): RedirectResponse
    {
        $request->validate([
            'order_ids'     => ['required', 'array'],
            'order_ids.*'   => ['exists:work_orders,id'],
            'reject_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = $request->filled('reject_reason') ? trim($request->reject_reason) : 'Rejected by Admin';

        $orders = WorkOrder::whereIn('id', $request->order_ids)
            ->where('status', 'pending')
            ->get();

        foreach ($orders as $workOrder) {
            $workOrder->update([
                'status'        => 'rejected',
                'craftsman_id'  => null,
                'reject_reason' => $reason,
            ]);

            $workOrder->logActivity(
                action: 'rejected',
                note: "Rejected by Admin. Reason: {$reason}",
                details: ['reason' => $reason]
            );
        }

        return back()->with('success', count($orders) . ' work orders successfully rejected.');
    }

    public function reject(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $request->validate([
            'reject_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = $request->filled('reject_reason') ? trim($request->reject_reason) : 'Rejected by Admin';

        $workOrder->update([
            'status'        => 'rejected',
            'craftsman_id'  => null,
            'reject_reason' => $reason,
        ]);

        $workOrder->logActivity(
            action: 'rejected',
            note: "Rejected by Admin. Reason: {$reason}",
            details: ['reason' => $reason]
        );

        return back()->with('success', "Order {$workOrder->work_order_no} has been rejected.");
    }

    public function undoAllocation(WorkOrder $workOrder): RedirectResponse
    {
        if ($workOrder->status !== 'allocated') {
            return back()->withErrors(['error' => 'Cannot undo allocation once work has started.']);
        }

        $prevName = optional($workOrder->craftsman)->name;

        $workOrder->update([
            'craftsman_id' => null,
            'status' => 'pending',
            'allocated_at' => null,
        ]);

        $workOrder->logActivity(
            action: 'undo_allocation',
            note: "Allocation undone by Admin. Removed from craftsman ({$prevName}) and returned to Pending.",
            details: ['previous_craftsman' => $prevName]
        );

        return back()->with('success', "Allocation cleared for {$workOrder->work_order_no}.");
    }

    public function returnOrder(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $request->validate([
            'return_due_date' => ['required', 'date', 'after_or_equal:today'],
            'return_reason' => ['required', 'string'],
            'return_image' => ['nullable', 'image', 'max:4096'],
        ]);

        $newReturnCount = ($workOrder->return_count ?? 0) + 1;

        $data = [
            'status' => 'returned',
            'return_due_date' => $request->return_due_date,
            'return_reason' => $request->return_reason,
            'return_count' => $newReturnCount,
        ];

        if ($request->hasFile('return_image')) {
            $data['return_image'] = $request->file('return_image')->store('returns', 'public');
        }

        $workOrder->update($data);

        // Invalidate any previously cached stamped images for this work order
        $cachedFiles = glob(storage_path("app/public/work_orders/stamped/wo_{$workOrder->id}_*.jpg"));
        if ($cachedFiles) {
            foreach ($cachedFiles as $file) {
                @unlink($file);
            }
        }

        $craftsmanName = optional($workOrder->craftsman)->name ?? 'Craftsman';
        $workOrder->logActivity(
            action: 'returned',
            note: "Returned to {$craftsmanName} for rework (Return #{$newReturnCount}). Due: " . Carbon::parse($request->return_due_date)->format('d M Y') . ". Reason: {$request->return_reason}",
            details: [
                'return_count'    => $newReturnCount,
                'return_due_date' => $request->return_due_date,
                'return_reason'   => $request->return_reason,
                'craftsman_name'  => $craftsmanName,
            ],
            attemptNumber: $newReturnCount
        );

        return back()->with('success', "Order {$workOrder->work_order_no} returned to craftsman for rework.");
    }

    public function approve(WorkOrder $workOrder): RedirectResponse
    {
        $workOrder->update([
            'completed_quantity' => $workOrder->quantity,
            'status' => 'completed',
            'approved_at' => Carbon::now(),
        ]);

        $workOrder->logActivity(
            action: 'completed',
            note: "Order approved by Admin and marked fully completed ({$workOrder->quantity}/{$workOrder->quantity} pieces).",
            details: [
                'completed_quantity' => $workOrder->quantity,
                'total_quantity'     => $workOrder->quantity,
            ]
        );

        return back()->with('success', "Order {$workOrder->work_order_no} fully approved and marked completed ({$workOrder->quantity}/{$workOrder->quantity}).");
    }

    public function updateQuantity(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $totalQty = (int) $workOrder->quantity;

        $validated = $request->validate([
            'completed_quantity' => ['required', 'integer', 'min:0', 'max:' . max(1, $totalQty)],
        ]);

        $completed = (int) $validated['completed_quantity'];

        if ($completed >= $totalQty && $totalQty > 0) {
            $workOrder->update([
                'completed_quantity' => $totalQty,
                'status' => 'completed',
                'approved_at' => Carbon::now(),
            ]);

            $workOrder->logActivity(
                action: 'completed',
                note: "Order fully completed ({$totalQty}/{$totalQty} pieces).",
                details: [
                    'completed_quantity' => $totalQty,
                    'total_quantity'     => $totalQty,
                ]
            );

            return back()->with('success', "Order {$workOrder->work_order_no} fully completed ({$totalQty}/{$totalQty}).");
        } elseif ($completed > 0) {
            $workOrder->update([
                'completed_quantity' => $completed,
                'status' => 'partially_completed',
            ]);

            $balance = $totalQty - $completed;
            $attemptNumber = $workOrder->logs()->where('action', 'partially_completed')->count() + 1;

            $suffix = match ($attemptNumber) {
                1 => '1st',
                2 => '2nd',
                3 => '3rd',
                default => "{$attemptNumber}th",
            };

            $workOrder->logActivity(
                action: 'partially_completed',
                note: "Partially completed ({$suffix} time): {$completed} of {$totalQty} completed ({$balance} balance remaining).",
                details: [
                    'completed_quantity' => $completed,
                    'total_quantity'     => $totalQty,
                    'balance_quantity'   => $balance,
                    'attempt_number'     => $attemptNumber,
                ],
                attemptNumber: $attemptNumber
            );

            return back()->with('success', "Order {$workOrder->work_order_no} updated: {$completed} of {$totalQty} completed ({$balance} balance remaining).");
        } else {
            $status = $workOrder->craftsman_id ? 'in_process' : 'pending';
            $workOrder->update([
                'completed_quantity' => 0,
                'status' => $status,
            ]);

            $workOrder->logActivity(
                action: 'reset',
                note: "Completed quantity reset to 0. Status reverted to " . ucwords(str_replace('_', ' ', $status)) . ".",
                details: ['completed_quantity' => 0]
            );

            return back()->with('success', "Order {$workOrder->work_order_no} completed quantity reset to 0.");
        }
    }

    public function undoCompletion(WorkOrder $workOrder): RedirectResponse
    {
        if ($workOrder->status !== 'completed') {
            return back()->withErrors(['error' => 'Can only undo completion on orders that are currently completed.']);
        }

        $newStatus = $workOrder->craftsman_id ? 'in_process' : 'pending';

        $workOrder->update([
            'status' => $newStatus,
            'approved_at' => null,
        ]);

        $craftsmanName = optional($workOrder->craftsman)->name;
        $workOrder->logActivity(
            action: 'undo_completion',
            note: "Completion undone by Admin. Order returned back to " . ucwords(str_replace('_', ' ', $newStatus)) . " for rework/review.",
            details: [
                'previous_status' => 'completed',
                'new_status'      => $newStatus,
                'craftsman_name'  => $craftsmanName,
            ]
        );

        return back()->with('success', "Order {$workOrder->work_order_no} completion undone. Reverted back to " . ucwords(str_replace('_', ' ', $newStatus)) . ".");
    }

    public function bulkComplete(Request $request): RedirectResponse
    {
        $request->validate([
            'order_ids' => ['required', 'array'],
            'order_ids.*' => ['exists:work_orders,id'],
        ]);

        $orders = WorkOrder::whereIn('id', $request->order_ids)->get();
        foreach ($orders as $order) {
            $order->update([
                'completed_quantity' => $order->quantity,
                'status' => 'completed',
                'approved_at' => Carbon::now(),
            ]);

            $order->logActivity(
                action: 'completed',
                note: "Marked completed via Bulk Action ({$order->quantity}/{$order->quantity} pieces).",
                details: [
                    'completed_quantity' => $order->quantity,
                    'total_quantity'     => $order->quantity,
                ]
            );
        }

        return back()->with('success', count($request->order_ids) . ' work orders marked as completed.');
    }

    public function print(WorkOrder $workOrder): View
    {
        $workOrder->load('craftsman');
        $workOrders = collect([$workOrder]);

        return view('admin.work_orders.print', compact('workOrders', 'workOrder'));
    }

    public function bulkPrint(Request $request): View
    {
        $request->validate([
            'order_ids' => ['required', 'array'],
            'order_ids.*' => ['exists:work_orders,id'],
        ]);

        $workOrders = WorkOrder::with('craftsman')->whereIn('id', $request->order_ids)->get();

        return view('admin.work_orders.print', compact('workOrders'));
    }

    // public function export(Request $request): BinaryFileResponse|RedirectResponse
    // {
    //     // 1. If specific order IDs are selected (checkbox selection)
    //     if ($request->has('order_ids') && ! empty($request->order_ids)) {
    //         $orderIds = is_array($request->order_ids) ? $request->order_ids : explode(',', (string) $request->order_ids);
    //         $orderIds = array_filter(array_map('trim', $orderIds));

    //         $orders = WorkOrder::whereIn('id', $orderIds)
    //             ->orderBy('created_at', 'desc')
    //             ->orderBy('id', 'desc')
    //             ->get();

    //         $fileName = 'work_orders_selected_' . Carbon::now()->format('Y-m-d_His') . '.xlsx';
    //     } else {
    //         // 2. Otherwise apply tab and filter toolbar parameters
    //         $currentTab = $request->input('tab', 'all');
    //         $query = WorkOrder::query()->orderBy('created_at', 'desc')->orderBy('id', 'desc');

    //         if ($request->filled('search')) {
    //             $this->applySearchFilter($query, $request->search);
    //         }

    //         if ($request->filled('reference_no')) {
    //             $this->applyRefNoFilter($query, $request->reference_no);
    //         }

    //         if ($request->filled('category')) {
    //             $query->where('category', $request->category);
    //         }

    //         if ($request->filled('subcategory')) {
    //             $query->where('subcategory', $request->subcategory);
    //         }

    //         if ($request->filled('craftsman_id')) {
    //             $craftsmanId = $request->craftsman_id;
    //             $query->where(function ($q) use ($craftsmanId) {
    //                 $q->where('craftsman_id', $craftsmanId)
    //                     ->orWhereExists(function ($sub) use ($craftsmanId) {
    //                         $sub->select(DB::raw(1))
    //                             ->from('design_codes')
    //                             ->join('craftsman_design_code', 'design_codes.id', '=', 'craftsman_design_code.design_code_id')
    //                             ->whereColumn('design_codes.code', 'work_orders.design_code')
    //                             ->where('craftsman_design_code.craftsman_id', $craftsmanId);
    //                     });
    //             });
    //         }

    //         if ($request->filled('design_code')) {
    //             $query->where('design_code', $request->design_code);
    //         }

    //         if ($request->filled('product_name')) {
    //             $query->where('product_name', $request->product_name);
    //         }

    //         $selectedOrderTypes = $request->input('order_type');
    //         if (! empty($selectedOrderTypes)) {
    //             if (is_string($selectedOrderTypes)) {
    //                 $selectedOrderTypes = array_values(array_filter(array_map('trim', explode(',', $selectedOrderTypes))));
    //             } elseif (is_array($selectedOrderTypes)) {
    //                 $selectedOrderTypes = array_values(array_filter(array_map('trim', $selectedOrderTypes)));
    //             } else {
    //                 $selectedOrderTypes = [];
    //             }
    //             if (! empty($selectedOrderTypes)) {
    //                 $this->applyOrderTypeFilter($query, $selectedOrderTypes);
    //             }
    //         }

    //         if ($request->filled('nickname')) {
    //             $nickFilter = trim($request->nickname);
    //             $query->where(function ($q) use ($nickFilter) {
    //                 $q->where('design_nickname', $nickFilter)
    //                     ->orWhereExists(function ($sub) use ($nickFilter) {
    //                         $sub->select(DB::raw(1))
    //                             ->from('design_codes')
    //                             ->whereColumn('design_codes.code', 'work_orders.design_code')
    //                             ->where('design_codes.nickname', $nickFilter);
    //                     });
    //             });
    //         }

    //         if ($request->filled('from_date')) {
    //             $query->whereDate('created_at', '>=', $request->from_date);
    //         }

    //         if ($request->filled('to_date')) {
    //             $query->whereDate('created_at', '<=', $request->to_date);
    //         }

    //         match ($currentTab) {
    //             'pending' => $query->where('status', 'pending'),
    //             'allocated' => $query->where('status', 'allocated'),
    //             'in_process' => $query->where('status', 'in_process'),
    //             'returned' => $query->where('status', 'returned'),
    //             'for_approval' => $query->where('status', 'for_approval'),
    //             'completed' => $query->where('status', 'completed'),
    //             'overdue' => $query->where('status', '!=', 'completed')->whereDate('due_date', '<', Carbon::today()),
    //             default => null,
    //         };

    //         $orders = $query->get();
    //         $fileName = 'work_orders_' . $currentTab . '_' . Carbon::now()->format('Y-m-d_His') . '.xlsx';
    //     }

    //     if ($orders->isEmpty()) {
    //         return back()->with('error', 'No orders found to export.');
    //     }

    //     return Excel::download(new WorkOrdersExport($orders), $fileName);
    // }

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        // 1. If specific order IDs are selected (checkbox selection)
        if ($request->has('order_ids') && ! empty($request->order_ids)) {
            $orderIds = is_array($request->order_ids) ? $request->order_ids : explode(',', (string) $request->order_ids);
            $orderIds = array_filter(array_map('trim', $orderIds));

            $orders = WorkOrder::whereIn('id', $orderIds)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            $fileName = 'work_orders_selected_' . Carbon::now()->format('Y-m-d_His') . '.xlsx';
        } else {
            // 2. Otherwise apply tab and filter toolbar parameters
            $currentTab = $request->input('tab', 'all');
            $query = WorkOrder::query()->orderBy('created_at', 'desc')->orderBy('id', 'desc');

            if ($request->filled('search')) {
                $this->applySearchFilter($query, $request->search);
            }

            if ($request->filled('reference_no')) {
                $this->applyRefNoFilter($query, $request->reference_no);
            }

            if ($request->filled('category')) {
                $query->where('category', $request->category);
            }

            if ($request->filled('subcategory')) {
                $query->where('subcategory', $request->subcategory);
            }

            if ($request->filled('craftsman_id')) {
                $craftsmanId = $request->craftsman_id;
                $query->where(function ($q) use ($craftsmanId) {
                    $q->where('craftsman_id', $craftsmanId)
                        ->orWhereExists(function ($sub) use ($craftsmanId) {
                            $sub->select(DB::raw(1))
                                ->from('design_codes')
                                ->join('craftsman_design_code', 'design_codes.id', '=', 'craftsman_design_code.design_code_id')
                                ->whereColumn('design_codes.code', 'work_orders.design_code')
                                ->where('craftsman_design_code.craftsman_id', $craftsmanId);
                        });
                });
            }

            if ($request->filled('design_code')) {
                $query->where('design_code', $request->design_code);
            }

            if ($request->filled('product_name')) {
                $query->where('product_name', $request->product_name);
            }

            $selectedOrderTypes = $request->input('order_type');
            if (! empty($selectedOrderTypes)) {
                if (is_string($selectedOrderTypes)) {
                    $selectedOrderTypes = array_values(array_filter(array_map('trim', explode(',', $selectedOrderTypes))));
                } elseif (is_array($selectedOrderTypes)) {
                    $selectedOrderTypes = array_values(array_filter(array_map('trim', $selectedOrderTypes)));
                } else {
                    $selectedOrderTypes = [];
                }
                if (! empty($selectedOrderTypes)) {
                    $this->applyOrderTypeFilter($query, $selectedOrderTypes);
                }
            }

            if ($request->filled('nickname')) {
                $nickFilter = trim($request->nickname);
                $query->where(function ($q) use ($nickFilter) {
                    $q->where('design_nickname', $nickFilter)
                        ->orWhereExists(function ($sub) use ($nickFilter) {
                            $sub->select(DB::raw(1))
                                ->from('design_codes')
                                ->whereColumn('design_codes.code', 'work_orders.design_code')
                                ->where('design_codes.nickname', $nickFilter);
                        });
                });
            }

            if ($request->filled('from_date')) {
                $query->whereDate('created_at', '>=', $request->from_date);
            }

            if ($request->filled('to_date')) {
                $query->whereDate('created_at', '<=', $request->to_date);
            }

            $combinedTabs = ['allocated', 'in_process', 'for_approval', 'partially_completed'];

            match ($currentTab) {
                'pending' => $query->where('status', 'pending'),
                'allocated', 'in_process', 'for_approval', 'partially_completed' => $query->whereIn('status', $combinedTabs),
                'returned' => $query->where('status', 'returned'),
                'completed' => $query->where('status', 'completed'),
                'overdue' => $query->where('status', '!=', 'completed')->whereDate('due_date', '<', Carbon::today()),
                default => null,
            };

            $orders = $query->get();

            $exportTabName = in_array($currentTab, $combinedTabs) ? 'combined_in_progress' : $currentTab;
            $fileName = 'work_orders_' . $exportTabName . '_' . Carbon::now()->format('Y-m-d_His') . '.xlsx';
        }

        if ($orders->isEmpty()) {
            return back()->with('error', 'No orders found to export.');
        }

        return Excel::download(new WorkOrdersExport($orders), $fileName);
    }

    public function destroy(WorkOrder $workOrder): RedirectResponse
    {
        $workOrder->delete();

        return redirect()->route('admin.work_orders.index')->with('success', 'Work order deleted.');
    }

    public function importForm(): View
    {
        $backUrl = session('admin_work_orders_url', route('admin.work_orders.index'));

        return view('admin.work_orders.import', compact('backUrl'));
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls,ods,xlsm,xlsb', 'max:20240'],
            'due_date_days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();
        $extension = $file->getClientOriginalExtension();

        $rows = [];

        if (in_array(strtolower($extension), ['csv', 'txt'])) {
            if (($handle = fopen($path, 'r')) !== false) {
                $firstLine = fgets($handle);
                rewind($handle);

                $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
                $header = fgetcsv($handle, 1000, $delimiter);

                $normalizedHeader = $header ? array_map(function ($h) {
                    return strtolower(trim(preg_replace('/[\x00-\x1F\x7F-\x9F\xEF\xBB\xBF]/u', '', (string) $h)));
                }, $header) : [];

                while (($row = fgetcsv($handle, 1000, $delimiter)) !== false) {
                    if (! empty($normalizedHeader) && count($normalizedHeader) === count($row)) {
                        $rows[] = array_combine($normalizedHeader, $row);
                    }
                }
                fclose($handle);
            }
        } else {
            // Excel files
            $spreadsheet = IOFactory::load($path);
            $worksheet = $spreadsheet->getActiveSheet();

            // Format data so dates appear as text instead of floats
            $data = $worksheet->toArray(null, true, true, false);

            if (count($data) > 0) {
                $header = array_shift($data);

                $validIndices = [];
                $normalizedHeader = [];
                foreach ($header as $index => $h) {
                    if ($h !== null && trim((string) $h) !== '') {
                        $validIndices[] = $index;
                        $normalizedHeader[] = strtolower(trim(preg_replace('/[\x00-\x1F\x7F-\x9F\xEF\xBB\xBF]/u', '', (string) $h)));
                    }
                }

                foreach ($data as $row) {
                    $isEmptyRow = true;
                    foreach ($row as $cell) {
                        if ($cell !== null && trim((string) $cell) !== '') {
                            $isEmptyRow = false;
                            break;
                        }
                    }
                    if ($isEmptyRow) {
                        continue;
                    }

                    $filteredRow = [];
                    foreach ($validIndices as $index) {
                        $filteredRow[] = $row[$index] ?? null;
                    }

                    if (count($normalizedHeader) === count($filteredRow)) {
                        $rows[] = array_combine($normalizedHeader, $filteredRow);
                    }
                }
            }
        }

        $importedCount = 0;
        $skippedCount = 0;
        $year = date('Y');

        $parseCustomDate = function ($dateVal) {
            if (empty($dateVal)) {
                return null;
            }
            $trimmed = trim((string) $dateVal);
            // Check if it's an Excel numeric date serial
            if (is_numeric($trimmed) && (float) $trimmed > 25000 && (float) $trimmed < 65000) {
                try {
                    return Carbon::instance(Date::excelToDateTimeObject((float) $trimmed));
                } catch (\Throwable $e) {
                }
            }
            foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd.m.Y', 'm/d/Y', 'd/m/y', 'd-m-y', 'd/m/Y H:i', 'd-m-Y H:i', 'Y-m-d H:i:s', 'd/m/Y H:i:s'] as $format) {
                try {
                    return Carbon::createFromFormat($format, $trimmed);
                } catch (\Throwable $e) {
                }
            }
            try {
                return Carbon::parse($trimmed);
            } catch (\Throwable $e) {
                return null;
            }
        };

        foreach ($rows as $cleanRow) {
            $getVal = function (array $keys) use ($cleanRow) {
                foreach ($keys as $key) {
                    $lowerKey = strtolower(trim($key));
                    if (array_key_exists($lowerKey, $cleanRow)) {
                        $val = trim($cleanRow[$lowerKey]);

                        return $val !== '' ? $val : null;
                    }
                }

                return null;
            };

            $referenceNo = $getVal(['order no', 'orderno', 'ref no', 'reference no']);

            if (! empty($referenceNo) && WorkOrder::where('reference_no', $referenceNo)->exists()) {
                $skippedCount++;

                continue;
            }

            $unitType = $getVal(['unit', 'unit type', 'unit_type']) ?? 'pcs';
            $orderDateStr = $getVal(['order date', 'orderdate', 'date', 'order_date', 'created at', 'created_at']);
            $expectedDateStr = $getVal(['expected date', 'expected_date', 'expecteddate', 'exp date', 'exp. date', 'exp_date', 'due date', 'due_date', 'duedate', 'expected delivery date', 'delivery date']);
            $productName = $getVal(['Product', 'product name', 'item', 'item name']) ?? 'Unknown Product';
            $designCode = $getVal(['Design', 'design code', 'code', 'designcode']) ?? 'DEFAULT';

            $excelNickname = $getVal(['nickname', 'design nickname', 'design_nickname', 'alias']);
            $seal = $getVal(['seal', '916 seal', 'hallmark seal', 'seal type']) ?? (stripos($referenceNo ?? '', 'ESO') !== false ? '916' : null);
            $weight = $getVal(['Weight', 'target weight', 'wt']);
            $size = $getVal(['Size']);
            $quantity = $getVal(['Quantity', 'qty', 'pcs']);
            $jobType = $getVal(['balance', 'job type', 'jobtype']);
            $instructions = $getVal(['remarks', 'instruction', 'instructions', 'note']);
            $orderType = $getVal(['Order Type', 'order_type', 'ordertype']);

            // Order Date becomes Created Date
            $parsedCreatedDate = $parseCustomDate($orderDateStr) ?? now();

            // Expected Date becomes Due Date for every order
            $parsedExpectedDate = $parseCustomDate($expectedDateStr);
            $dueDateDays = (int) ($request->due_date_days ?? 7);

            if ($parsedExpectedDate) {
                $dueDate = $parsedExpectedDate->toDateString();
            } else {
                $dueDate = $parsedCreatedDate->copy()->addDays($dueDateDays)->toDateString();
            }

            $lastOrder = WorkOrder::whereYear('created_at', $year)->latest('id')->first();
            $nextNumber = $lastOrder ? ((int) substr(str_replace('_', '-', $lastOrder->work_order_no), -4)) + 1 : ($importedCount + 1);
            $workOrderNo = 'WO-' . $year . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            $designCodeStr = ! empty($designCode) ? $designCode : 'DEFAULT';

            $existingDesign = DesignCode::where('code', $designCodeStr)->first();

            if (! empty($excelNickname)) {
                $nickname = $excelNickname;
            } elseif ($existingDesign && $existingDesign->nickname && $existingDesign->nickname !== $existingDesign->code) {
                $nickname = $existingDesign->nickname;
            } else {
                $nickname = null;
            }

            DesignCode::firstOrCreate(
                ['code' => $designCodeStr],
                ['nickname' => $nickname]
            );

            if (! empty($excelNickname) && $existingDesign) {
                $existingDesign->update(['nickname' => $excelNickname]);
            }

            // Check if design code is mapped to a craftsman for auto-allocation
            $craftsmanId = null;
            $status = 'pending';
            $imagePath = null;
            $designCodeModel = DesignCode::with('craftsmen')->where('code', $designCodeStr)->first();

            if ($designCodeModel) {
                if ($designCodeModel->image) {
                    $imagePath = $designCodeModel->image;
                }
            }

            $workOrder = WorkOrder::create([
                'work_order_no' => $workOrderNo,
                'reference_no' => $referenceNo,
                'product_name' => $productName,
                'design_code' => $designCodeStr,
                'design_nickname' => $nickname,
                'unit_type' => $unitType,
                'quantity' => is_numeric($quantity) ? (int) $quantity : 1,
                'category' => null,
                'size' => $size,
                'hallmark_purity' => null,
                'seal' => $seal,
                'target_weight' => is_numeric($weight) ? (float) $weight : 0.000,
                'job_type' => $jobType,
                'instructions' => $instructions,
                'craftsman_id' => $craftsmanId,
                'status' => $status,
                'due_date' => $dueDate,
                'allocated_at' => $craftsmanId ? Carbon::now() : null,
                'created_at' => $parsedCreatedDate,
                'order_type' => $orderType,
                'design_image' => $imagePath,
            ]);

            if ($parsedCreatedDate && $workOrder->created_at != $parsedCreatedDate) {
                $workOrder->created_at = $parsedCreatedDate;
                $workOrder->saveQuietly();
            }

            $workOrder->logActivity(
                action: 'created',
                note: "Work order created via Excel/CSV import. Quantity: {$workOrder->quantity} {$workOrder->unit_type}, Weight: {$workOrder->target_weight}g.",
                details: [
                    'source' => 'import',
                    'work_order_no' => $workOrder->work_order_no,
                    'reference_no' => $workOrder->reference_no,
                    'quantity' => $workOrder->quantity,
                    'due_date' => $dueDate,
                ]
            );

            $importedCount++;
        }

        $backUrl = session('admin_work_orders_url', route('admin.work_orders.index'));

        return redirect($backUrl)->with('success', "Successfully imported {$importedCount} work orders. ({$skippedCount} duplicates skipped).");
    }

    /**
     * Apply keyword and multi-ref search filters to a work orders query.
     */
    protected function applySearchFilter(mixed $query, mixed $search): void
    {
        if (blank($search)) {
            return;
        }

        if (is_array($search)) {
            $rawSearch = implode(',', array_filter(array_map('strval', $search)));
        } else {
            $rawSearch = trim((string) $search);
        }

        if ($rawSearch === '') {
            return;
        }

        // Check for multiple tokens separated by commas, semicolons, or newlines
        $multiTokens = preg_split('/[\r\n,;]+/', $rawSearch, -1, PREG_SPLIT_NO_EMPTY);
        $multiTokens = array_values(array_filter(array_map('trim', $multiTokens)));

        // If only 1 token resulted, check if it contains space-separated tokens resembling reference or work order numbers
        if (count($multiTokens) === 1) {
            $spaceTokens = preg_split('/\s+/', $multiTokens[0], -1, PREG_SPLIT_NO_EMPTY);
            if (count($spaceTokens) > 1 && collect($spaceTokens)->every(fn($t) => preg_match('/^(REF|WO|\d|[A-Z]{2,}-\d)/i', $t))) {
                $multiTokens = $spaceTokens;
            }
        }

        if (count($multiTokens) > 1) {
            $query->where(function ($q) use ($multiTokens) {
                // Exact matching on indexed columns
                $q->whereIn('reference_no', $multiTokens)
                    ->orWhereIn('work_order_no', $multiTokens);

                // Partial matching across reference numbers, work order numbers, and details
                if (count($multiTokens) <= 50) {
                    foreach ($multiTokens as $token) {
                        $q->orWhere('reference_no', 'like', "%{$token}%")
                            ->orWhere('work_order_no', 'like', "%{$token}%")
                            ->orWhere('design_code', 'like', "%{$token}%")
                            ->orWhere('product_name', 'like', "%{$token}%");
                    }
                }
            });

            return;
        }

        // Standard single search term
        $query->where(function ($q) use ($rawSearch) {
            $q->where('work_order_no', 'like', "%{$rawSearch}%")
                ->orWhere('reference_no', 'like', "%{$rawSearch}%")
                ->orWhere('product_name', 'like', "%{$rawSearch}%")
                ->orWhere('design_code', 'like', "%{$rawSearch}%")
                ->orWhere('design_nickname', 'like', "%{$rawSearch}%")
                ->orWhere('seal', 'like', "%{$rawSearch}%")
                ->orWhere('craftsman_id', 'like', "%{$rawSearch}%")
                ->orWhereExists(function ($sub) use ($rawSearch) {
                    $sub->select(DB::raw(1))
                        ->from('design_codes')
                        ->whereColumn('design_codes.code', 'work_orders.design_code')
                        ->where('design_codes.nickname', 'like', "%{$rawSearch}%");
                });
        });
    }

    /**
     * Apply explicit reference number filter (supports single, array, comma/newline/space separated).
     */
    protected function applyRefNoFilter(mixed $query, mixed $referenceNo): void
    {
        if (blank($referenceNo)) {
            return;
        }

        $refs = is_array($referenceNo)
            ? $referenceNo
            : preg_split('/[\r\n,;\s]+/', (string) $referenceNo, -1, PREG_SPLIT_NO_EMPTY);
        $refs = array_values(array_filter(array_map('trim', $refs)));

        if (! empty($refs)) {
            $query->where(function ($q) use ($refs) {
                $q->whereIn('reference_no', $refs)
                    ->orWhereIn('work_order_no', $refs);

                if (count($refs) <= 50) {
                    foreach ($refs as $r) {
                        $q->orWhere('reference_no', 'like', "%{$r}%")
                            ->orWhere('work_order_no', 'like', "%{$r}%");
                    }
                }
            });
        }
    }

    /**
     * Apply order type filter (supports multiple selection and special 'ESO' reference matching).
     */
    protected function applyOrderTypeFilter(mixed $query, mixed $orderTypes): void
    {
        if (empty($orderTypes)) {
            return;
        }

        if (is_string($orderTypes)) {
            $orderTypes = array_values(array_filter(array_map('trim', explode(',', $orderTypes))));
        } elseif (is_array($orderTypes)) {
            $orderTypes = array_values(array_filter(array_map('trim', $orderTypes)));
        } else {
            return;
        }

        if (empty($orderTypes)) {
            return;
        }

        $hasEso = false;
        $hasReturned = false;
        $otherTypes = [];
        foreach ($orderTypes as $type) {
            if (strcasecmp($type, 'ESO') === 0) {
                $hasEso = true;
            } elseif (strcasecmp($type, 'Returned') === 0) {
                $hasReturned = true;
            } else {
                $otherTypes[] = $type;
            }
        }

        $query->where(function ($q) use ($hasEso, $hasReturned, $otherTypes) {
            $hasCondition = false;

            if (! empty($otherTypes)) {
                $q->whereIn('order_type', $otherTypes);
                $hasCondition = true;
            }

            if ($hasEso) {
                if ($hasCondition) {
                    $q->orWhere('order_type', 'ESO')
                        ->orWhere('reference_no', 'like', '%ESO%');
                } else {
                    $q->where(function ($sub) {
                        $sub->where('order_type', 'ESO')
                            ->orWhere('reference_no', 'like', '%ESO%');
                    });
                    $hasCondition = true;
                }
            }

            if ($hasReturned) {
                $returnedCondition = function ($sub) {
                    $sub->where('status', 'returned')
                        ->orWhere('return_count', '>', 0)
                        ->orWhere('order_type', 'Returned');
                };

                if ($hasCondition) {
                    $q->orWhere($returnedCondition);
                } else {
                    $q->where($returnedCondition);
                    $hasCondition = true;
                }
            }
        });
    }

    /**
     * Display the Craftsman All grouped work-orders summary page, optionally filtered by status tab.
     */
    public function craftsmanAll(Request $request): View
    {
        $report = $this->buildCraftsmanAllData($request);
        $craftsmen = Craftsman::orderBy('name')->get(['id', 'name']);

        return view('admin.work_orders.craftsman_all', [
            'groupedByCraftsman' => $report['grouped_by_craftsman'],
            'flatRows'           => $report['flat_rows'],
            'summary'            => $report['summary'],
            'craftsmen'          => $craftsmen,
            'currentTab'         => $report['current_tab'],
            'statusOptions'      => $this->craftsmanAllStatusOptions(),
        ]);
    }

    /**
     * Download the Craftsman All grouped work-orders report as Excel (.xlsx).
     */
    // public function craftsmanAllExport(Request $request): BinaryFileResponse|RedirectResponse
    // {
    //     $report = $this->buildCraftsmanAllData($request);

    //     if ($report['flat_rows']->isEmpty()) {
    //         return back()->with('error', 'No work orders found to export.');
    //     }

    //     $statusSuffix = $report['current_tab'] !== 'all' ? "_{$report['current_tab']}" : '_all';
    //     $fileName = "craftsman{$statusSuffix}_work_orders_" . Carbon::now()->format('Y-m-d_His') . '.xlsx';

    //     return Excel::download(new CraftsmanAllExport($report['flat_rows']), $fileName);
    // }

    public function craftsmanAllExport(Request $request): BinaryFileResponse|RedirectResponse
    {
        $report = $this->buildCraftsmanAllData($request, true);

        if ($report['flat_rows']->isEmpty()) {
            return back()->with('error', 'No work orders found to export.');
        }

        $combinedTabs = ['allocated', 'in_process', 'for_approval', 'partially_completed'];
        $currentTab = $report['current_tab'];

        if (in_array($currentTab, $combinedTabs)) {
            $statusSuffix = '_combined_in_progress';
        } elseif ($currentTab !== 'all') {
            $statusSuffix = "_{$currentTab}";
        } else {
            $statusSuffix = '_all';
        }

        $fileName = "craftsman{$statusSuffix}_work_orders_" . Carbon::now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new CraftsmanAllExport($report['flat_rows']), $fileName);
    }

    /**
     * Render a print-ready A4 view for saving/printing Craftsman All as PDF.
     */
    public function craftsmanAllPrint(Request $request): View
    {
        $report = $this->buildCraftsmanAllData($request);

        $selectedCraftsmanName = null;
        if ($request->filled('craftsman_id')) {
            if ($request->craftsman_id === 'unassigned') {
                $selectedCraftsmanName = 'Unassigned';
            } else {
                $selectedCraftsmanName = Craftsman::where('id', $request->craftsman_id)->value('name');
            }
        }

        return view('admin.work_orders.craftsman_all_print', [
            'groupedByCraftsman'    => $report['grouped_by_craftsman'],
            'flatRows'              => $report['flat_rows'],
            'summary'               => $report['summary'],
            'selectedCraftsmanName' => $selectedCraftsmanName,
            'currentTab'            => $report['current_tab'],
            'statusOptions'         => $this->craftsmanAllStatusOptions(),
        ]);
    }

    /**
     * Apply the status tab constraint to a WorkOrder query.
     */
    protected function applyTabStatusFilter(Builder $query, string $tab): void
    {
        match ($tab) {
            'pending'             => $query->where('status', 'pending'),
            'allocated'           => $query->where('status', 'allocated'),
            'in_process'          => $query->where('status', 'in_process'),
            'rejected'            => $query->where('status', 'rejected'),
            'partially_completed' => $query->where('status', 'partially_completed'),
            'returned'            => $query->where('status', 'returned'),
            'for_approval'        => $query->where('status', 'for_approval'),
            'completed'           => $query->where('status', 'completed'),
            'overdue'             => $query->where('status', '!=', 'completed')->whereDate('due_date', '<', Carbon::today()),
            default               => null,
        };
    }

    /**
     * Get the ordered map of status tab keys to display labels for Craftsman All.
     *
     * @return array<string, string>
     */
    protected function craftsmanAllStatusOptions(): array
    {
        return [
            'all'                 => 'All Statuses',
            'pending'             => 'Pending',
            'allocated'           => 'Allocated',
            'in_process'          => 'In Process',
            'for_approval'        => 'For Approval',
            'partially_completed' => 'Partially Completed',
            'completed'           => 'Completed',
            'rejected'            => 'Rejected',
            'returned'            => 'Returned',
            'overdue'             => 'Overdue',
        ];
    }

    /**
     * Build grouped Craftsman All data (across all statuses or filtered by status tab),
     * grouped by Craftsman + Design Code + Weight + Length + Size.
     *
     * @return array{
     *     current_tab: string,
     *     grouped_by_craftsman: \Illuminate\Support\Collection<int, array<string, mixed>>,
     *     flat_rows: \Illuminate\Support\Collection<int, array<string, mixed>>,
     *     summary: array{total_craftsmen: int, total_groups: int, total_orders: int, total_quantity: int}
     * }
     */
    protected function buildCraftsmanAllData(Request $request,bool $isExport = false): array
    {
        // $statusOptions = $this->craftsmanAllStatusOptions();
        // $requestedTab = (string) ($request->query('tab') ?: $request->query('status') ?: 'all');
        // $currentTab = array_key_exists($requestedTab, $statusOptions) ? $requestedTab : 'all';

        // $query = WorkOrder::with('craftsman')
        //     ->orderBy('created_at', 'desc')
        //     ->orderBy('id', 'desc');

        // $this->applyTabStatusFilter($query, $currentTab);
        $statusOptions = $this->craftsmanAllStatusOptions();
        $requestedTab = (string) ($request->query('tab') ?: $request->query('status') ?: 'all');
        $currentTab = array_key_exists($requestedTab, $statusOptions) ? $requestedTab : 'all';

        $query = WorkOrder::with('craftsman')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        $combinedTabs = ['allocated', 'in_process', 'for_approval', 'partially_completed'];

        if ($isExport && in_array($currentTab, $combinedTabs, true)) {
            $query->whereIn('status', $combinedTabs);
        } else {
            $this->applyTabStatusFilter($query, $currentTab);
        }

        if ($request->filled('craftsman_id')) {
            if ($request->craftsman_id === 'unassigned') {
                $query->whereNull('craftsman_id');
            } else {
                $query->where('craftsman_id', (int) $request->craftsman_id);
            }
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $this->applySearchFilter($query, $request->search);
        }

        if ($request->filled('design_code')) {
            $query->where('design_code', $request->design_code);
        }

        if ($request->filled('product_name')) {
            $query->where('product_name', $request->product_name);
        }

        $orders = $query->get();
        $designNicknameMap = DesignCode::whereNotNull('nickname')
            ->where('nickname', '!=', '')
            ->pluck('nickname', 'code');

        $groups = [];
        foreach ($orders as $order) {
            $craftsmanId = $order->craftsman_id ? (int) $order->craftsman_id : 0;
            $craftsmanName = $order->craftsman?->name ?? 'Unassigned';

            $rawCode = trim((string) ($order->design_code ?? ''));
            $normCode = strtolower($rawCode);
            $normWeight = $order->target_weight !== null ? number_format((float) $order->target_weight, 3, '.', '') : '';
            $rawLength = trim((string) ($order->length ?? ''));
            $normLength = strtolower($rawLength);
            $rawSize = trim((string) ($order->size ?? ''));
            $normSize = strtolower($rawSize);

            $groupKey = implode('|', [$craftsmanId, $normCode, $normWeight, $normLength, $normSize]);

            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'craftsman_id'      => $craftsmanId,
                    'craftsman_name'    => $craftsmanName,
                    'design_code'       => $rawCode !== '' ? $rawCode : '-',
                    'target_weight_raw' => $order->target_weight !== null ? (float) $order->target_weight : null,
                    'target_weight'     => $order->target_weight !== null ? number_format((float) $order->target_weight, 3) : '-',
                    'length'            => $rawLength !== '' ? $rawLength : '-',
                    'size'              => $rawSize !== '' ? $rawSize : '-',
                    'ref_list'          => [],
                    'product_list'      => [],
                    'nickname_list'     => [],
                    'dates'             => [],
                    'order_count'       => 0,
                    'total_quantity'    => 0,
                    'order_type_list'   => [],
                ];
            }

            $ref = trim((string) ($order->reference_no ?? ''));
            if ($ref !== '' && ! in_array($ref, $groups[$groupKey]['ref_list'], true)) {
                $groups[$groupKey]['ref_list'][] = $ref;
            }

            $product = trim((string) ($order->product_name ?? ''));
            if ($product !== '' && ! in_array($product, $groups[$groupKey]['product_list'], true)) {
                $groups[$groupKey]['product_list'][] = $product;
            }

            $nickname = trim((string) ($order->design_nickname ?? ''));
            if ($nickname === '' || $nickname === $order->design_code) {
                $mappedNick = trim((string) ($designNicknameMap[$order->design_code] ?? ''));
                $nickname = ($mappedNick !== '' && $mappedNick !== $order->design_code) ? $mappedNick : '';
            }
            if ($nickname !== '' && ! in_array($nickname, $groups[$groupKey]['nickname_list'], true)) {
                $groups[$groupKey]['nickname_list'][] = $nickname;
            }

            $orderType = trim((string) ($order->order_type ?? ''));
            if ($orderType !== '' && ! in_array($orderType, $groups[$groupKey]['order_type_list'], true)) {
                $groups[$groupKey]['order_type_list'][] = $orderType;
            }

            if ($order->created_at) {
                $groups[$groupKey]['dates'][] = $order->created_at->copy()->timezone('Asia/Kolkata');
            }

            $groups[$groupKey]['order_count']++;
            $groups[$groupKey]['total_quantity'] += (int) ($order->quantity ?? 0);
        }

        $flatRows = collect($groups)->map(function (array $g): array {
            $dates = collect($g['dates'])->sort()->values();
            $dateDisplay = '-';
            if ($dates->isNotEmpty()) {
                $firstDate = $dates->first()->format('d M Y');
                $lastDate = $dates->last()->format('d M Y');
                $dateDisplay = $firstDate === $lastDate ? $firstDate : "{$firstDate} - {$lastDate}";
            }

            return [
                'craftsman_id'      => $g['craftsman_id'],
                'craftsman_name'    => $g['craftsman_name'],
                'reference_numbers' => ! empty($g['ref_list']) ? implode(', ', $g['ref_list']) : '-',
                'ref_list'          => $g['ref_list'],
                'product_names'     => ! empty($g['product_list']) ? implode(', ', $g['product_list']) : '-',
                'design_nicknames'  => ! empty($g['nickname_list']) ? implode(', ', $g['nickname_list']) : '-',
                'design_code'       => $g['design_code'],
                'target_weight_raw' => $g['target_weight_raw'],
                'target_weight'     => $g['target_weight'],
                'length'            => $g['length'],
                'size'              => $g['size'],
                'order_count'       => $g['order_count'],
                'total_quantity'    => $g['total_quantity'],
                'date_display'      => $dateDisplay,
                'order_type'        => ! empty($g['order_type_list']) ? implode(', ', $g['order_type_list']) : '-',
            ];
        })->sortBy([
            fn(array $a, array $b) => strcasecmp($a['craftsman_name'], $b['craftsman_name']),
            fn(array $a, array $b) => strcasecmp($a['design_code'], $b['design_code']),
            fn(array $a, array $b) => ($a['target_weight_raw'] ?? -1) <=> ($b['target_weight_raw'] ?? -1),
            fn(array $a, array $b) => strnatcasecmp($a['size'], $b['size']),
            fn(array $a, array $b) => strnatcasecmp($a['length'], $b['length']),
        ])->values();

        $designTotals = [];
        foreach ($flatRows as $row) {
            $designKey = $row['craftsman_id'] . '|' . strtolower($row['design_code']);
            if (! isset($designTotals[$designKey])) {
                $designTotals[$designKey] = ['order_count' => 0, 'total_quantity' => 0];
            }
            $designTotals[$designKey]['order_count'] += $row['order_count'];
            $designTotals[$designKey]['total_quantity'] += $row['total_quantity'];
        }

        $prevCraftsmanId = null;
        $prevDesignCode = null;
        $prevProduct = null;
        $prevNickname = null;

        $flatRows = $flatRows->map(function (array $row) use (&$prevCraftsmanId, &$prevDesignCode, &$prevProduct, &$prevNickname, $designTotals): array {
            $isRepeatCode = ($prevCraftsmanId === $row['craftsman_id'])
                && ($prevDesignCode !== null)
                && strcasecmp($prevDesignCode, $row['design_code']) === 0;

            $designKey = $row['craftsman_id'] . '|' . strtolower($row['design_code']);
            $designOrderCount = $designTotals[$designKey]['order_count'] ?? $row['order_count'];
            $designTotalQty = $designTotals[$designKey]['total_quantity'] ?? $row['total_quantity'];

            $row['is_repeat_design_code'] = $isRepeatCode;
            $row['display_design_code'] = $isRepeatCode ? '' : $row['design_code'];
            $row['display_product_names'] = ($isRepeatCode && $prevProduct === $row['product_names']) ? '' : $row['product_names'];
            $row['display_design_nicknames'] = ($isRepeatCode && $prevNickname === $row['design_nicknames']) ? '' : $row['design_nicknames'];
            $row['design_order_count'] = $designOrderCount;
            $row['design_total_quantity'] = $designTotalQty;
            $row['display_design_order_count'] = $isRepeatCode ? null : $designOrderCount;
            $row['display_design_total_quantity'] = $isRepeatCode ? null : $designTotalQty;

            $prevCraftsmanId = $row['craftsman_id'];
            $prevDesignCode = $row['design_code'];
            $prevProduct = $row['product_names'];
            $prevNickname = $row['design_nicknames'];

            return $row;
        })->values();

        $groupedByCraftsman = $flatRows->groupBy('craftsman_id')->map(function ($rows) {
            $first = $rows->first();

            return [
                'craftsman_id'   => $first['craftsman_id'],
                'craftsman_name' => $first['craftsman_name'],
                'rows'           => $rows->values(),
                'group_count'    => $rows->count(),
                'order_count'    => $rows->sum('order_count'),
                'total_quantity' => $rows->sum('total_quantity'),
            ];
        })->values();

        return [
            'current_tab'          => $currentTab,
            'grouped_by_craftsman' => $groupedByCraftsman,
            'flat_rows'            => $flatRows,
            'summary'              => [
                'total_craftsmen' => $groupedByCraftsman->count(),
                'total_groups'    => $flatRows->count(),
                'total_orders'    => $flatRows->sum('order_count'),
                'total_quantity'  => $flatRows->sum('total_quantity'),
            ],
        ];
    }
}
