<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Craftsman All - Work Orders Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm;
            }

            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
                background: white !important;
            }

            .no-print {
                display: none !important;
            }

            .avoid-break {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body class="bg-slate-100 text-slate-900 font-sans p-4 sm:p-8">

    <div class="max-w-7xl mx-auto space-y-6">
        <!-- Print Controls -->
        <div
            class="no-print flex items-center justify-between bg-white border border-slate-200 rounded-xl p-4 shadow-sm">
            <div class="text-sm text-slate-600">
                Use your browser's <strong>Save as PDF</strong> destination in the print dialog to download as PDF.
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()"
                    class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-sm">
                    Print / Save as PDF
                </button>
                <button type="button" onclick="window.close()"
                    class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold rounded-lg">
                    Close
                </button>
            </div>
        </div>

        <!-- Report Header -->
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <div
                class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-200 pb-3 mb-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">
                        {{ ($currentTab ?? 'all') !== 'all' ? 'Craftsman ' . ($statusOptions[$currentTab] ?? ucfirst($currentTab)) : 'Craftsman All' }} — Work Orders Summary
                    </h1>
                    <p class="text-xs text-slate-500">
                        Generated: {{ \Carbon\Carbon::now('Asia/Kolkata')->format('d M Y, h:i A') }}
                        @if(($currentTab ?? 'all') !== 'all')
                            &bull; Status: <strong>{{ $statusOptions[$currentTab] ?? ucfirst(str_replace('_', ' ', $currentTab)) }}</strong>
                        @endif
                        @if($selectedCraftsmanName)
                            &bull; Craftsman: <strong>{{ $selectedCraftsmanName }}</strong>
                        @endif
                        @if(request('from_date') || request('to_date'))
                            &bull; Date:
                            <strong>{{ request('from_date') ?: 'Start' }}</strong> to
                            <strong>{{ request('to_date') ?: 'Today' }}</strong>
                        @endif
                    </p>
                </div>
                <div class="flex gap-4 text-xs">
                    <span>Craftsmen: <strong>{{ $summary['total_craftsmen'] }}</strong></span>
                    <span>Groups: <strong>{{ $summary['total_groups'] }}</strong></span>
                    <span>Orders: <strong>{{ $summary['total_orders'] }}</strong></span>
                    <span>Total Qty: <strong>{{ $summary['total_quantity'] }}</strong></span>
                </div>
            </div>

            @if($groupedByCraftsman->isEmpty())
                <div class="py-8 text-center text-slate-500 text-sm">No work orders found for the selected filters.</div>
            @else
                <div class="space-y-5">
                    @foreach($groupedByCraftsman as $craftsmanGroup)
                        <div class="border border-slate-300 rounded-lg overflow-hidden avoid-break">
                            <div class="px-4 py-2 bg-slate-800 text-white flex items-center justify-between text-xs">
                                <span class="font-bold text-sm">{{ $craftsmanGroup['craftsman_name'] }}</span>
                                <span>
                                    Groups: <strong>{{ $craftsmanGroup['group_count'] }}</strong>
                                    &bull; Orders: <strong>{{ $craftsmanGroup['order_count'] }}</strong>
                                    &bull; Total Qty: <strong>{{ $craftsmanGroup['total_quantity'] }}</strong>
                                </span>
                            </div>

                            <table class="w-full border-collapse text-[11px]">
                                <thead>
                                    <tr class="bg-slate-100 border-b border-slate-300 text-slate-700 uppercase">
                                        <th class="px-2.5 py-2 text-left font-bold border-r border-slate-200">#</th>
                                        <th class="px-2.5 py-2 text-left font-bold border-r border-slate-200">Reference No</th>
                                        <th class="px-2.5 py-2 text-left font-bold border-r border-slate-200">Product Name</th>
                                        <th class="px-2.5 py-2 text-left font-bold border-r border-slate-200">Design Nickname
                                        </th>
                                        
                                        <th class="px-2.5 py-2 text-center font-bold border-r border-slate-200">Design Qty</th>
                                        <th class="px-2.5 py-2 text-right font-bold border-r border-slate-200">Weight (g)</th>
                                        <th class="px-2.5 py-2 text-left font-bold border-r border-slate-200">Size</th>
                                        <!-- <th class="px-2.5 py-2 text-center font-bold border-r border-slate-200">WO Count</th>
                                        <th class="px-2.5 py-2 text-left font-bold border-r border-slate-200">Design Code</th> -->
                                        <th class="px-2.5 py-2 text-center font-bold border-r border-slate-200">Qty</th>
                                        <th class="px-2.5 py-2 text-center font-bold border-r border-slate-200">Design Orders
                                        </th>
                                        <!-- <th class="px-2.5 py-2 text-left font-bold border-r border-slate-200">Length</th> -->
                                        
                                        
                                        <!-- <th class="px-2.5 py-2 text-left font-bold">Date</th> -->
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($craftsmanGroup['rows'] as $row)
                                        <tr
                                            class="last:border-b-0 {{ $row['is_repeat_design_code'] ? 'border-t border-slate-100' : 'border-t border-slate-300' }}">
                                            <td class="px-2.5 py-1.5 border-r border-slate-200">{{ $loop->iteration }}</td>
                                            <td class="px-2.5 py-1.5 border-r border-slate-200 font-mono">
                                                {{ $row['reference_numbers'] }}</td>
                                            <td class="px-2.5 py-1.5 border-r border-slate-200">{{ $row['display_product_names'] }}
                                            </td>
                                            <td class="px-2.5 py-1.5 border-r border-slate-200">
                                                {{ $row['display_design_nicknames'] }}</td>
                                            <td class="px-2.5 py-1.5 border-r border-slate-200 font-mono font-bold">
                                                {{ $row['display_design_code'] }}</td>
                                            
                                            <td class="px-2.5 py-1.5 border-r border-slate-200 text-right font-semibold">
                                                {{ $row['target_weight'] }}</td>
                                            <td class="px-2.5 py-1.5 border-r border-slate-200">{{ $row['size'] }}</td>
                                            <!-- <td class="px-2.5 py-1.5 border-r border-slate-200 text-center font-bold">
                                                {{ $row['order_count'] }}</td>
                                            <td class="px-2.5 py-1.5 border-r border-slate-200 text-center font-bold">
                                                {{ $row['display_design_order_count'] ?? '' }}</td> -->
                                                <td class="px-2.5 py-1.5 border-r border-slate-200 text-center font-bold">
                                                {{ $row['total_quantity'] }}</td>
                                            <td class="px-2.5 py-1.5 border-r border-slate-200 text-center font-bold">
                                                {{ $row['display_design_total_quantity'] ?? '' }}</td>
                                            <!-- <td class="px-2.5 py-1.5 border-r border-slate-200">{{ $row['length'] }}</td> -->
                                            
                                            
                                            <!-- <td class="px-2.5 py-1.5 whitespace-nowrap">{{ $row['date_display'] }}</td> -->
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 250);
        });
    </script>
</body>

</html>