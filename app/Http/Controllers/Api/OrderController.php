<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Craftsman;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Unified Customer Orders listing.
     * Auto-detects Admin (system-wide view-only) vs Craftsman (scoped to self).
     * If filter options are queried (e.g. ?filter=product_name), delegates to filters().
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($this->isFilterOptionsRequest($request)) {
            return $this->filters($request);
        }

        if ($user instanceof Admin) {
            return $this->adminIndex($request);
        }

        if ($user instanceof Craftsman) {
            return $this->craftsmanIndex($request, $user);
        }

        return response()->json(['success' => false, 'message' => 'Unauthorized role.'], 403);
    }

    /**
     * Dedicated Endpoint: Order types only.
     */
    public function orderTypes(Request $request): JsonResponse
    {
        $request->merge(['type' => 'order_type']);
        return $this->filters($request);
    }

    /**
     * Get filter options for Customer Orders.
     */
    public function filters(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user instanceof Admin;
        $isCraftsman = $user instanceof Craftsman;

        if (! $isAdmin && ! $isCraftsman) {
            return response()->json(['success' => false, 'message' => 'Unauthorized role.'], 403);
        }

        $rawType = $request->input('type')
            ?? $request->input('filter')
            ?? $request->input('field')
            ?? $request->input('name')
            ?? $request->input('key')
            ?? $request->input('get')
            ?? $request->input('filter_type')
            ?? '';

        if ($rawType === '') {
            if ($request->has('order_type') || $request->has('order_types')) {
                $rawType = 'order_type';
            } elseif ($request->has('product_name') || $request->has('product_names')) {
                $rawType = 'product_name';
            } elseif ($request->has('reference_number') || $request->has('reference_numbers') || $request->has('ref_no') || $request->has('reference_no')) {
                $rawType = 'reference_number';
            }
        }

        $normalizedType = $this->normalizeFilterType((string) $rawType) ?? 'all';

        $searchTerm = ($request->filled('q') || $request->filled('search'))
            ? trim((string) ($request->q ?? $request->search))
            : null;

        // 1. Single filter requested
        if ($normalizedType === 'reference_number') {
            $query = Order::query();
            if (! $isAdmin) {
                $query->where('craftsman_id', $user->id);
            }
            $query->whereNotNull('reference_number')->where('reference_number', '!=', '');
            if ($searchTerm !== null && $searchTerm !== '') {
                $query->where('reference_number', 'like', "%{$searchTerm}%");
            }
            $refs = $query->distinct()->orderBy('reference_number')->pluck('reference_number')->values();

            return response()->json([
                'success'           => true,
                'role'              => $isAdmin ? 'admin' : 'craftsman',
                'filter'            => 'reference_number',
                'reference_numbers' => $refs,
                'items'             => $refs,
            ]);
        }

        if ($normalizedType === 'product_name') {
            $query = Order::query();
            if (! $isAdmin) {
                $query->where('craftsman_id', $user->id);
            }
            $query->whereNotNull('product_name')->where('product_name', '!=', '');
            if ($searchTerm !== null && $searchTerm !== '') {
                $query->where('product_name', 'like', "%{$searchTerm}%");
            }
            $products = $query->distinct()->orderBy('product_name')->pluck('product_name')->values();

            return response()->json([
                'success'       => true,
                'role'          => $isAdmin ? 'admin' : 'craftsman',
                'filter'        => 'product_name',
                'product_names' => $products,
                'items'         => $products,
            ]);
        }

        if ($normalizedType === 'order_type') {
            $query = Order::query();
            if (! $isAdmin) {
                $query->where('craftsman_id', $user->id);
            }
            $query->whereNotNull('order_type')->where('order_type', '!=', '');
            if ($searchTerm !== null && $searchTerm !== '') {
                $query->where('order_type', 'like', "%{$searchTerm}%");
            }
            $types = $query->distinct()->orderBy('order_type')->pluck('order_type')->values();

            return response()->json([
                'success'     => true,
                'role'        => $isAdmin ? 'admin' : 'craftsman',
                'filter'      => 'order_type',
                'order_types' => $types,
                'items'       => $types,
            ]);
        }

        // 2. All filters
        return response()->json([
            'success' => true,
            'role'    => $isAdmin ? 'admin' : 'craftsman',
            'data'    => $this->getOrderFilterOptions($isAdmin, $isCraftsman ? $user : null),
        ]);
    }

    /**
     * Normalize filter type string (handles spaces, hyphens, and plurals).
     */
    protected function normalizeFilterType(string $type): ?string
    {
        $type = strtolower(trim($type));
        $type = preg_replace('/[\s-]+/', '_', $type);

        return match ($type) {
            'reference', 'references', 'reference_number', 'reference_numbers', 'reference_no', 'ref_no' => 'reference_number',
            'product', 'products', 'product_names', 'product_name' => 'product_name',
            'order_type', 'order_types', 'type', 'types' => 'order_type',
            'status', 'statuses', 'tab', 'tabs' => 'status',
            'all', 'all_filters', 'filters', 'filter_options' => 'all',
            default => null,
        };
    }

    /**
     * Check if request asks for filter options.
     * Detects explicit filter parameters (?filter=product_name or ?filter=product name) AND direct bare flags (/api/customer-orders?order_type).
     */
    protected function isFilterOptionsRequest(Request $request): bool
    {
        if ($request->has('get_filters') || $request->has('filter_options') || $request->has('get_filter') || $request->has('all_filters')) {
            return true;
        }

        $explicit = (string) ($request->input('filter') ?? $request->input('type') ?? $request->input('field') ?? $request->input('get') ?? '');
        if ($explicit !== '' && $this->normalizeFilterType($explicit) !== null) {
            return true;
        }

        // Direct query parameter flags (e.g. /api/customer-orders?order_type or ?product_name or ?reference_number)
        $filterKeys = ['order_type', 'order_types', 'product_name', 'product_names', 'reference_number', 'reference_numbers', 'reference_no', 'ref_no'];
        foreach ($filterKeys as $key) {
            if ($request->has($key)) {
                $val = $request->input($key);
                $normalizedVal = is_array($val) ? '' : strtolower(trim((string) $val));
                if ($val === null || $val === '' || in_array($normalizedVal, ['true', 'all', 'yes', 'list', 'filter', 'options'], true)) {
                    return true;
                }
                if ($normalizedVal === '1' && ! $request->hasAny(['tab', 'tabs', 'status', 'page', 'current_page', 'per_page', 'limit'])) {
                    return true;
                }

                if ($request->has('q') || $request->has('search_filter')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Unified Customer Order details.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Craftsman && (int) $order->craftsman_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. This customer order is not assigned to you.',
            ], 403);
        }

        $order->load([
            'craftsman',
            'logs' => fn($q) => $q->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
        ]);

        $transformed = $this->transformOrder($order, $user);
        $transformed['logs'] = $order->logs->map(fn($log) => [
            'id' => $log->id,
            'action' => $log->action,
            'action_label' => $log->action_label,
            'status' => $log->status,
            'badge_color' => $log->badge_color,
            'attempt_number' => $log->attempt_number,
            'actor_type' => $log->actor_type,
            'actor_name' => $log->actor_name,
            'note' => $log->note,
            'details' => $log->details,
            'created_at' => $log->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A'),
            'created_at_iso' => $log->created_at?->timezone('Asia/Kolkata')->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'role' => $user instanceof Admin ? 'admin' : 'craftsman',
            'data' => $transformed,
        ]);
    }

    /**
     * Craftsman Action: Update order status (in_progress, completed).
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Craftsman) {
            return response()->json(['success' => false, 'message' => 'Action available to Craftsman only.'], 403);
        }

        if ((int) $order->craftsman_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:in_progress,in_process,for_approval,completed'],
        ]);

        $statusToSet = $validated['status'];
        if (in_array($statusToSet, ['completed', 'for_approval'])) {
            $statusToSet = 'for_approval';
        } elseif (in_array($statusToSet, ['in_progress', 'in_process'])) {
            $statusToSet = 'in_process';
        }

        $order->update([
            'status' => $statusToSet,
        ]);

        if ($statusToSet === 'for_approval') {
            $order->logActivity(
                action: 'for_approval',
                note: "Order submitted for approval by Craftsman {$user->name}.",
                details: [
                    'status' => 'for_approval',
                    'craftsman_name' => $user->name,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => "Order submitted for approval successfully.",
                'data' => $this->transformOrder($order->fresh(), $user),
            ]);
        }

        $order->logActivity(
            action: 'in_process',
            note: "Order marked as In Process by Craftsman {$user->name}.",
            details: [
                'status' => 'in_process',
                'craftsman_name' => $user->name,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Order marked as In Process successfully.",
            'data' => $this->transformOrder($order->fresh(), $user),
        ]);
    }

    /**
     * Craftsman Action: Accept allocated customer order.
     */
    public function accept(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Craftsman) {
            return response()->json(['success' => false, 'message' => 'Action available to Craftsman only.'], 403);
        }

        if ((int) $order->craftsman_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        if ($order->status !== 'allocated') {
            return response()->json([
                'success' => false,
                'message' => "Order cannot be accepted in status '{$order->status}'.",
            ], 422);
        }

        $order->update([
            'status' => 'in_process',
        ]);

        $order->logActivity(
            action: 'in_process',
            note: "Order accepted by Craftsman {$user->name}. Fabrication started (In Process).",
            details: [
                'craftsman_id' => $user->id,
                'craftsman_name' => $user->name,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Order #{$order->reference_number} accepted successfully.",
            'data' => $this->transformOrder($order->fresh(), $user),
        ]);
    }

    /**
     * Craftsman / Admin Action: Reject customer order.
     */
    public function reject(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Craftsman && !$user instanceof Admin) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        if ($user instanceof Craftsman && (int) $order->craftsman_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $validated = $request->validate([
            'reject_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = $validated['reject_reason'] ?? ($user instanceof Craftsman ? 'Rejected by Craftsman' : 'Rejected by Admin');

        $order->update([
            'status' => 'returned',
        ]);

        $order->logActivity(
            action: 'returned',
            note: "Order rejected by " . ($user instanceof Craftsman ? "Craftsman {$user->name}" : "Admin {$user->name}") . ". Reason: {$reason}",
            details: [
                'reject_reason' => $reason,
                'actor_id' => $user->id,
                'actor_name' => $user->name,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Order #{$order->reference_number} has been rejected.",
            'data' => $this->transformOrder($order->fresh(), $user),
        ]);
    }

    /**
     * Craftsman Action: Complete / Submit order for admin approval.
     */
    public function submitForApproval(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Craftsman) {
            return response()->json(['success' => false, 'message' => 'Action available to Craftsman only.'], 403);
        }

        if ((int) $order->craftsman_id !== (int) $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        if (!in_array($order->status, ['allocated', 'in_process', 'in_progress', 'returned'])) {
            return response()->json([
                'success' => false,
                'message' => "Cannot submit order in status '{$order->status}'.",
            ], 422);
        }

        $order->update([
            'status' => 'for_approval',
        ]);

        $order->logActivity(
            action: 'for_approval',
            note: "Submitted by Craftsman {$user->name} for Admin approval.",
            details: [
                'craftsman_name' => $user->name,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Order #{$order->reference_number} submitted for Admin approval.",
            'data' => $this->transformOrder($order->fresh(), $user),
        ]);
    }

    /**
     * Admin Action: Allocate order to craftsman.
     */
    public function allocate(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Admin) {
            return response()->json(['success' => false, 'message' => 'Action available to Admin only.'], 403);
        }

        $validated = $request->validate([
            'craftsman_id' => ['required', 'exists:craftsmen,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        $craftsman = Craftsman::find($validated['craftsman_id']);

        $updateData = [
            'craftsman_id' => $craftsman->id,
            'status' => 'allocated',
        ];

        if (!empty($validated['due_date'])) {
            $updateData['due_date'] = $validated['due_date'];
        }

        $order->update($updateData);

        $order->logActivity(
            action: 'allocated',
            note: "Order allocated to Craftsman {$craftsman->name} by Admin {$user->name}.",
            details: [
                'craftsman_id' => $craftsman->id,
                'craftsman_name' => $craftsman->name,
                'admin_name' => $user->name,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Order #{$order->reference_number} allocated to {$craftsman->name} successfully.",
            'data' => $this->transformOrder($order->fresh(), $user),
        ]);
    }

    /**
     * Admin Action: Approve order and mark completed.
     */
    public function approve(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Admin) {
            return response()->json(['success' => false, 'message' => 'Action available to Admin only.'], 403);
        }

        $order->update([
            'status' => 'completed',
        ]);

        $craftsmanName = optional($order->craftsman)->name ?? 'Craftsman';

        $order->logActivity(
            action: 'completed',
            note: "Order approved and marked completed by Admin {$user->name}.",
            details: [
                'status' => 'completed',
                'craftsman_name' => $craftsmanName,
                'admin_name' => $user->name,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Order #{$order->reference_number} approved and marked completed successfully.",
            'data' => $this->transformOrder($order->fresh(), $user),
        ]);
    }

    /**
     * Craftsman Action: Bulk Accept allocated customer orders.
     */
    public function bulkAccept(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Craftsman) {
            return response()->json(['success' => false, 'message' => 'Action available to Craftsman only.'], 403);
        }

        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $orders = Order::whereIn('id', $validated['order_ids'])
            ->where('craftsman_id', $user->id)
            ->where('status', 'allocated')
            ->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No allocated customer orders found matching the provided IDs.',
            ], 422);
        }

        foreach ($orders as $order) {
            $order->update([
                'status' => 'in_process',
            ]);

            $order->logActivity(
                action: 'in_process',
                note: "Order accepted via bulk action by Craftsman {$user->name}.",
                details: ['craftsman_name' => $user->name]
            );
        }

        return response()->json([
            'success' => true,
            'message' => "{$orders->count()} orders accepted successfully.",
        ]);
    }

    /**
     * Craftsman / Admin Action: Bulk Reject customer orders.
     */
    public function bulkReject(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Craftsman && !$user instanceof Admin) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'reject_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = $validated['reject_reason'] ?? ($user instanceof Craftsman ? 'Rejected by Craftsman via bulk action' : 'Rejected by Admin via bulk action');

        $query = Order::whereIn('id', $validated['order_ids']);
        if ($user instanceof Craftsman) {
            $query->where('craftsman_id', $user->id)->where('status', 'allocated');
        }

        $orders = $query->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No eligible orders found matching the provided IDs.',
            ], 422);
        }

        foreach ($orders as $order) {
            $order->update([
                'status' => 'returned',
            ]);

            $order->logActivity(
                action: 'returned',
                note: "Order rejected via bulk action by " . ($user instanceof Craftsman ? "Craftsman {$user->name}" : "Admin {$user->name}") . ". Reason: {$reason}",
                details: [
                    'reject_reason' => $reason,
                    'actor_name' => $user->name,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => "{$orders->count()} orders rejected successfully.",
        ]);
    }

    /**
     * Craftsman Action: Bulk Complete / Submit orders for approval.
     */
    public function bulkComplete(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Craftsman) {
            return response()->json(['success' => false, 'message' => 'Action available to Craftsman only.'], 403);
        }

        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $orders = Order::whereIn('id', $validated['order_ids'])
            ->where('craftsman_id', $user->id)
            ->whereIn('status', ['allocated', 'in_process', 'in_progress', 'returned'])
            ->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No eligible customer orders found for completion/approval submission.',
            ], 422);
        }

        foreach ($orders as $order) {
            $order->update([
                'status' => 'for_approval',
            ]);

            $order->logActivity(
                action: 'for_approval',
                note: "Submitted in bulk by Craftsman {$user->name} for Admin approval.",
                details: ['craftsman_name' => $user->name]
            );
        }

        return response()->json([
            'success' => true,
            'message' => "{$orders->count()} orders submitted for approval successfully.",
        ]);
    }

    /**
     * Alias for bulkComplete.
     */
    public function bulkSubmit(Request $request): JsonResponse
    {
        return $this->bulkComplete($request);
    }

    /**
     * Admin Action: Bulk Allocate customer orders to a craftsman.
     */
    public function bulkAllocate(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Admin) {
            return response()->json(['success' => false, 'message' => 'Action available to Admin only.'], 403);
        }

        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'craftsman_id' => ['required', 'exists:craftsmen,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        $craftsman = Craftsman::find($validated['craftsman_id']);
        $orders = Order::whereIn('id', $validated['order_ids'])->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No orders found matching the provided IDs.',
            ], 422);
        }

        foreach ($orders as $order) {
            $updateData = [
                'craftsman_id' => $craftsman->id,
                'status' => 'allocated',
            ];

            if (!empty($validated['due_date'])) {
                $updateData['due_date'] = $validated['due_date'];
            }

            $order->update($updateData);

            $order->logActivity(
                action: 'allocated',
                note: "Order allocated to Craftsman {$craftsman->name} via bulk action by Admin {$user->name}.",
                details: [
                    'craftsman_id' => $craftsman->id,
                    'craftsman_name' => $craftsman->name,
                    'admin_name' => $user->name,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => "{$orders->count()} orders allocated to {$craftsman->name} successfully.",
        ]);
    }

    /**
     * Admin Action: Bulk Approve customer orders and mark as completed.
     */
    public function bulkApprove(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof Admin) {
            return response()->json(['success' => false, 'message' => 'Action available to Admin only.'], 403);
        }

        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $orders = Order::whereIn('id', $validated['order_ids'])->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No orders found matching the provided IDs.',
            ], 422);
        }

        foreach ($orders as $order) {
            $order->update([
                'status' => 'completed',
            ]);

            $craftsmanName = optional($order->craftsman)->name ?? 'Craftsman';

            $order->logActivity(
                action: 'completed',
                note: "Order approved and marked completed via bulk action by Admin {$user->name}.",
                details: [
                    'status' => 'completed',
                    'craftsman_name' => $craftsmanName,
                    'admin_name' => $user->name,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => "{$orders->count()} orders approved and marked as completed successfully.",
        ]);
    }

    /**
     * Apply keyword and multi-ref search filters to a customer orders query.
     */
    protected function applySearchFilter(mixed $query, ?string $search): void
    {
        if (blank($search)) {
            return;
        }

        $rawSearch = trim((string) $search);

        // Check for multiple tokens separated by commas, semicolons, or newlines
        $multiTokens = preg_split('/[\r\n,;]+/', $rawSearch, -1, PREG_SPLIT_NO_EMPTY);
        $multiTokens = array_values(array_filter(array_map('trim', $multiTokens)));

        // Space-separated tokens resembling reference numbers
        if (count($multiTokens) === 1) {
            $spaceTokens = preg_split('/\s+/', $multiTokens[0], -1, PREG_SPLIT_NO_EMPTY);
            if (count($spaceTokens) > 1 && collect($spaceTokens)->every(fn($t) => preg_match('/^(REF|ORD|\d|[A-Z]{2,}-\d)/i', $t))) {
                $multiTokens = $spaceTokens;
            }
        }

        if (count($multiTokens) > 1) {
            $query->where(function ($q) use ($multiTokens) {
                $q->whereIn('reference_number', $multiTokens);

                if (count($multiTokens) <= 50) {
                    foreach ($multiTokens as $token) {
                        $q->orWhere('reference_number', 'like', "%{$token}%")
                            ->orWhere('product_name', 'like', "%{$token}%")
                            ->orWhere('order_type', 'like', "%{$token}%");
                    }
                }
            });

            return;
        }

        $query->where(function ($q) use ($rawSearch) {
            $q->where('reference_number', 'like', "%{$rawSearch}%")
                ->orWhere('product_name', 'like', "%{$rawSearch}%")
                ->orWhere('notes', 'like', "%{$rawSearch}%")
                ->orWhere('order_type', 'like', "%{$rawSearch}%")
                ->orWhere('size', 'like', "%{$rawSearch}%")
                ->orWhereHas('craftsman', function ($sub) use ($rawSearch) {
                    $sub->where('name', 'like', "%{$rawSearch}%")
                        ->orWhere('mobile', 'like', "%{$rawSearch}%");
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

        if (!empty($refs)) {
            $query->where(function ($q) use ($refs) {
                $q->whereIn('reference_number', $refs);

                if (count($refs) <= 50) {
                    foreach ($refs as $r) {
                        $q->orWhere('reference_number', 'like', "%{$r}%");
                    }
                }
            });
        }
    }

    /**
     * Internal: Admin listing logic.
     */
    protected function adminIndex(Request $request): JsonResponse
    {
        $query = Order::with('craftsman');

        $status = $request->input('status') ?? $request->input('tab') ?? $request->input('tabs') ?? 'all';
        $status = strtolower(trim((string) $status));
        $status = str_replace('-', '_', $status);
        if ($status === 'inprocess') {
            $status = 'in_process';
        }

        // 1-4. Apply shared filters and Admin craftsman filter
        $this->applyCommonOrderFilters($query, $request);
        $this->applyCraftsmanFilter($query, $request);

        // Clone base query before status tab filter for accurate tab counts
        $baseQuery = clone $query;

        // 5. Tab / Status Filtering
        if (!empty($status) && $status !== 'all') {
            if (in_array($status, ['in_process', 'in_progress'])) {
                $query->whereIn('status', ['in_process', 'in_progress']);
            } else {
                $query->where('status', $status);
            }
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'allocated' => (clone $baseQuery)->where('status', 'allocated')->count(),
            'in_progress' => (clone $baseQuery)->whereIn('status', ['in_process', 'in_progress'])->count(),
            'for_approval' => (clone $baseQuery)->where('status', 'for_approval')->count(),
            'returned' => (clone $baseQuery)->where('status', 'returned')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
        ];

        $tabs = [
            [
                'key' => 'all',
                'label' => 'All Orders',
                'count' => $counts['all'],
                'is_active' => $status === 'all' || empty($status),
            ],
            [
                'key' => 'pending',
                'label' => 'Pending',
                'count' => $counts['pending'],
                'is_active' => $status === 'pending',
            ],
            [
                'key' => 'allocated',
                'label' => 'Allocated',
                'count' => $counts['allocated'],
                'is_active' => $status === 'allocated',
            ],
            [
                'key' => 'in_progress',
                'label' => 'In Process',
                'count' => $counts['in_progress'],
                'is_active' => in_array($status, ['in_progress', 'in_process']),
            ],
            [
                'key' => 'for_approval',
                'label' => 'For Approval',
                'count' => $counts['for_approval'],
                'is_active' => $status === 'for_approval',
            ],
            [
                'key' => 'returned',
                'label' => 'Returned',
                'count' => $counts['returned'],
                'is_active' => $status === 'returned',
            ],
            [
                'key' => 'completed',
                'label' => 'Completed',
                'count' => $counts['completed'],
                'is_active' => $status === 'completed',
            ],
        ];

        $perPage = $this->resolvePerPage($request, 15);
        $paginator = $query->latest('id')->paginate($perPage)->withQueryString();

        $items = $paginator->getCollection()->map(fn(Order $order) => $this->transformOrder($order, $request->user()));
        $pagination = $this->formatPagination($paginator);
        $filterOptions = $this->getOrderFilterOptions(true);

        return response()->json([
            'success' => true,
            'role' => 'admin',
            'data' => array_merge([
                'current_tab'    => $status ?: 'all',
                'counts'         => $counts,
                'tabs'           => $tabs,
                'filter_options' => $filterOptions,
                'items'          => $items,
            ], $pagination),
        ]);
    }

    /**
     * Internal: Craftsman listing logic.
     */
    protected function craftsmanIndex(Request $request, Craftsman $craftsman): JsonResponse
    {
        $query = Order::where('craftsman_id', $craftsman->id);

        $currentTab = $request->input('tab') ?? $request->input('tabs') ?? $request->input('status') ?? 'all';
        $currentTab = strtolower(trim((string) $currentTab));
        $currentTab = str_replace('-', '_', $currentTab);

        if ($currentTab === 'inprocess') {
            $currentTab = 'in_progress';
        }

        // 1-4. Apply shared filters
        $this->applyCommonOrderFilters($query, $request);

        $baseQuery = clone $query;

        if (!empty($currentTab) && $currentTab !== 'all') {
            if (in_array($currentTab, ['in_process', 'in_progress'])) {
                $query->whereIn('status', ['in_process', 'in_progress']);
            } else {
                $query->where('status', $currentTab);
            }
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'allocated' => (clone $baseQuery)->where('status', 'allocated')->count(),
            'in_progress' => (clone $baseQuery)->whereIn('status', ['in_process', 'in_progress'])->count(),
            'for_approval' => (clone $baseQuery)->where('status', 'for_approval')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
        ];

        $tabs = [
            [
                'key' => 'all',
                'label' => 'All Assigned',
                'count' => $counts['all'],
                'is_active' => $currentTab === 'all' || empty($currentTab),
            ],
            [
                'key' => 'allocated',
                'label' => 'Allocated',
                'count' => $counts['allocated'],
                'is_active' => $currentTab === 'allocated',
            ],
            [
                'key' => 'in_progress',
                'label' => 'In Process',
                'count' => $counts['in_progress'],
                'is_active' => in_array($currentTab, ['in_progress', 'in_process']),
            ],
            [
                'key' => 'for_approval',
                'label' => 'For Approval',
                'count' => $counts['for_approval'],
                'is_active' => $currentTab === 'for_approval',
            ],
            [
                'key' => 'completed',
                'label' => 'Completed',
                'count' => $counts['completed'],
                'is_active' => $currentTab === 'completed',
            ],
        ];

        $perPage = $this->resolvePerPage($request, 15);
        $paginator = $query->latest('id')->paginate($perPage)->withQueryString();

        $items = $paginator->getCollection()->map(fn(Order $order) => $this->transformOrder($order, $craftsman));
        $pagination = $this->formatPagination($paginator);
        $filterOptions = $this->getOrderFilterOptions(false, $craftsman);

        return response()->json([
            'success' => true,
            'role' => 'craftsman',
            'data' => array_merge([
                'current_tab'    => $currentTab ?: 'all',
                'counts'         => $counts,
                'tabs'           => $tabs,
                'filter_options' => $filterOptions,
                'items'          => $items,
            ], $pagination),
        ]);
    }

    /**
     * Resolve per-page limit supporting per_page, limit, and perPage with bounds check.
     */
    protected function resolvePerPage(Request $request, int $default = 15, int $max = 100): int
    {
        $val = $request->input('per_page') ?? $request->input('limit') ?? $request->input('perPage') ?? $default;
        return min(max((int) $val, 1), $max);
    }

    /**
     * Format pagination metadata with navigation URLs and item boundaries matching standard Laravel paginator.
     */
    protected function formatPagination($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'first_page_url' => $paginator->url(1),
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'last_page_url' => $paginator->url($paginator->lastPage()),
            'links' => method_exists($paginator, 'linkCollection')
                ? $paginator->linkCollection()->toArray()
                : [],
            'next_page_url' => $paginator->nextPageUrl(),
            'path' => $paginator->path(),
            'per_page' => $paginator->perPage(),
            'prev_page_url' => $paginator->previousPageUrl(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
            'has_more_pages' => $paginator->hasMorePages(),
        ];
    }

    /**
     * Transform an Order model.
     */
    protected function transformOrder(Order $order, $user): array
    {
        return [
            'id' => $order->id,
            'reference_number' => $order->reference_number,
            'order_no' => $order->reference_number ?? $order->order_no ?? ('ORD-' . $order->id),
            'customer_name' => $order->customer_name ?? null,
            'customer_phone' => $order->customer_phone ?? null,
            'product_name' => $order->product_name,
            'order_type' => $order->order_type,
            'category' => $order->category ?? null,
            'purity' => $order->purity ?? null,
            'weight' => $order->weight,
            'size' => $order->size,
            'length' => $order->length,
            'quantity' => $order->quantity,
            'status' => $order->status,
            'created_date' => $order->created_date?->format('Y-m-d'),
            'due_date' => $order->due_date?->format('Y-m-d'),
            'due_date_formatted' => $order->due_date?->format('d M Y'),
            'image_url' => $order->image ? url('storage/' . $order->image) : null,
            'notes' => $order->notes ?? $order->description ?? null,
            'craftsman' => $order->craftsman ? [
                'id' => $order->craftsman->id,
                'name' => $order->craftsman->name,
                'mobile' => $order->craftsman->mobile,
            ] : null,
            'actions' => [
                'can_mark_in_progress' => $user instanceof Craftsman && in_array($order->status, ['allocated', 'pending']),
                'can_mark_completed' => $user instanceof Craftsman && in_array($order->status, ['allocated', 'in_progress', 'in_process']),
                'can_accept' => $user instanceof Craftsman && $order->status === 'allocated',
                'can_reject' => $user instanceof Craftsman && $order->status === 'allocated',
                'can_allocate' => $user instanceof Admin && in_array($order->status, ['pending', 'returned', 'allocated']),
                'can_approve' => $user instanceof Admin && $order->status === 'for_approval',
            ],
            'timestamps' => [
                'created_at' => $order->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A'),
                'updated_at' => $order->updated_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A'),
            ],
        ];
    }

    /**
     * Apply shared reference number, product name, order type, search, and date filters to customer orders.
     */
    protected function applyCommonOrderFilters(mixed $query, Request $request): void
    {
        $refInput = $request->input('ref_no') ?? $request->input('reference_number') ?? $request->input('reference_no');
        if (! blank($refInput)) {
            $this->applyRefNoFilter($query, $refInput);
        }

        if ($request->filled('search')) {
            $this->applySearchFilter($query, $request->search);
        }

        $productInput = $request->input('product_name') ?? $request->input('product_names');
        if (! blank($productInput)) {
            if (is_array($productInput)) {
                $products = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $productInput), fn ($v) => $v !== ''));
                if (! empty($products)) {
                    $query->whereIn('product_name', $products);
                }
            } else {
                $query->where('product_name', trim((string) $productInput));
            }
        }

        $orderTypeInput = $request->input('order_type') ?? $request->input('order_types');
        if (! empty($orderTypeInput)) {
            $types = is_array($orderTypeInput)
                ? $orderTypeInput
                : preg_split('/[\r\n,;]+/', (string) $orderTypeInput, -1, PREG_SPLIT_NO_EMPTY);
            $types = array_values(array_filter(array_map('trim', $types)));
            if (! empty($types)) {
                $query->whereIn('order_type', $types);
            }
        }

        $fromDate = $request->input('from_date')
            ?? $request->input('date_from')
            ?? $request->input('created_at_from')
            ?? $request->input('created_from')
            ?? $request->input('create_at')
            ?? $request->input('create_from')
            ?? $request->input('created_date_from')
            ?? $request->input('created_at');
        if (! blank($fromDate)) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        $toDate = $request->input('to_date')
            ?? $request->input('date_to')
            ?? $request->input('created_at_to')
            ?? $request->input('created_to')
            ?? $request->input('create_to')
            ?? $request->input('created_date_to');
        if (! blank($toDate)) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($request->filled('due_date_from')) {
            $query->whereDate('due_date', '>=', $request->due_date_from);
        }
        if ($request->filled('due_date_to')) {
            $query->whereDate('due_date', '<=', $request->due_date_to);
        }
    }

    /**
     * Apply Admin-side craftsman filter supporting IDs, names, mobiles, comma-separated lists, JSON arrays, and arrays.
     */
    protected function applyCraftsmanFilter(mixed $query, Request $request): void
    {
        $idKeys = ['craftsman_id', 'craftsman_ids'];
        $nameKeys = ['craftsman', 'craftsmen', 'craftsman_name', 'craftsman_names', 'worker', 'workers'];

        $tokens = [];
        foreach (array_merge($idKeys, $nameKeys) as $key) {
            if (! $request->filled($key)) {
                continue;
            }

            $raw = $request->input($key);
            $items = is_array($raw) ? $raw : [$raw];
            $isIdKey = in_array($key, $idKeys, true);

            foreach ($items as $item) {
                if (is_array($item)) {
                    continue;
                }
                $trimmedItem = trim((string) $item);
                if (str_starts_with($trimmedItem, '[') && str_ends_with($trimmedItem, ']')) {
                    $decoded = json_decode($trimmedItem, true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $val) {
                            $val = trim((string) $val);
                            if ($val !== '' && strcasecmp($val, 'all') !== 0) {
                                $tokens[] = ['value' => $val, 'is_id_key' => $isIdKey];
                            }
                        }
                        continue;
                    }
                }
                $split = preg_split('/[\r\n,;]+/', $trimmedItem, -1, PREG_SPLIT_NO_EMPTY);
                foreach ($split as $token) {
                    $token = trim($token);
                    if ($token !== '' && strcasecmp($token, 'all') !== 0) {
                        $tokens[] = ['value' => $token, 'is_id_key' => $isIdKey];
                    }
                }
            }
        }

        if (empty($tokens)) {
            return;
        }

        $craftsmanIds = [];
        foreach ($tokens as $entry) {
            $val = $entry['value'];

            if (ctype_digit($val)) {
                $numericVal = (int) $val;
                if ($entry['is_id_key'] || Craftsman::where('id', $numericVal)->exists()) {
                    if ($numericVal > 0) {
                        $craftsmanIds[] = $numericVal;
                    }
                    continue;
                }
            }

            $matchedIds = Craftsman::query()
                ->where(function ($q) use ($val) {
                    $q->where('name', $val)->orWhere('mobile', $val);
                })
                ->pluck('id')
                ->all();

            if (empty($matchedIds)) {
                $matchedIds = Craftsman::query()
                    ->where(function ($q) use ($val) {
                        $q->where('name', 'like', "%{$val}%")->orWhere('mobile', 'like', "%{$val}%");
                    })
                    ->pluck('id')
                    ->all();
            }

            foreach ($matchedIds as $id) {
                $craftsmanIds[] = (int) $id;
            }
        }

        $craftsmanIds = array_values(array_unique($craftsmanIds));

        if (empty($craftsmanIds)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->whereIn('craftsman_id', $craftsmanIds);
    }

    /**
     * Build combined filter options payload for Admin or Craftsman Customer Orders.
     */
    protected function getOrderFilterOptions(bool $isAdmin, ?Craftsman $craftsman = null): array
    {
        $refQuery = Order::query()->whereNotNull('reference_number')->where('reference_number', '!=', '');
        $productQuery = Order::query()->whereNotNull('product_name')->where('product_name', '!=', '');
        $typeQuery = Order::query()->whereNotNull('order_type')->where('order_type', '!=', '');

        if (! $isAdmin && $craftsman) {
            $refQuery->where('craftsman_id', $craftsman->id);
            $productQuery->where('craftsman_id', $craftsman->id);
            $typeQuery->where('craftsman_id', $craftsman->id);
        }

        $referenceNumbers = $refQuery->distinct()->orderBy('reference_number')->pluck('reference_number')->values();
        $products = $productQuery->distinct()->orderBy('product_name')->pluck('product_name')->values();
        $types = $typeQuery->distinct()->orderBy('order_type')->pluck('order_type')->values();

        return [
            'reference_numbers' => $referenceNumbers,
            'product_names'     => $products,
            'order_types'       => $types,
            'statuses'          => $isAdmin
                ? ['pending', 'allocated', 'in_process', 'for_approval', 'returned', 'completed']
                : ['allocated', 'in_process', 'for_approval', 'completed'],
        ];
    }
}

