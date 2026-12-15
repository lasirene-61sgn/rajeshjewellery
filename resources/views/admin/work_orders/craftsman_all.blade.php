@extends('layouts.admin')

@section('title', 'Craftsman All - Work Orders Summary')

@section('content')
<div class="space-y-6">

    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold text-slate-800">
                    {{ $currentTab !== 'all' ? 'Craftsman ' . ($statusOptions[$currentTab] ?? ucfirst($currentTab)) : 'Craftsman All' }}
                </h1>
                @if($currentTab !== 'all')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-800 border border-sky-200">
                        Status: {{ $statusOptions[$currentTab] ?? ucfirst(str_replace('_', ' ', $currentTab)) }}
                    </span>
                @endif
            </div>
            <p class="text-sm text-slate-500">
                Grouped work orders by Craftsman, Design Code, Weight, Length, and Size
                {{ $currentTab !== 'all' ? 'for ' . ($statusOptions[$currentTab] ?? $currentTab) . ' status.' : 'across all statuses.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.work_orders.craftsman-all.export', request()->query()) }}"
               class="inline-flex items-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Download Excel
            </a>

            <a href="{{ route('admin.work_orders.craftsman-all.print', request()->query()) }}" target="_blank"
               class="inline-flex items-center px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Download / Print PDF
            </a>

            <a href="{{ route('admin.work_orders.index', $currentTab !== 'all' ? ['tab' => $currentTab] : []) }}"
               class="inline-flex items-center px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-sm font-medium rounded-lg shadow-sm transition-colors">
                Back to Work Orders
            </a>
        </div>
    </div>

    <!-- Filters (Filtered or Without Filter) -->
    <form method="GET" action="{{ route('admin.work_orders.craftsman-all') }}" class="bg-white border border-slate-200 rounded-xl shadow-sm p-4">
        @if(request('design_code'))
            <input type="hidden" name="design_code" value="{{ request('design_code') }}">
        @endif
        @if(request('product_name'))
            <input type="hidden" name="product_name" value="{{ request('product_name') }}">
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Craftsman</label>
                <select name="craftsman_id" class="w-full text-xs border-slate-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-2">
                    <option value="">All Craftsmen</option>
                    <option value="unassigned" {{ request('craftsman_id') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    @foreach($craftsmen as $c)
                        <option value="{{ $c->id }}" {{ (string) request('craftsman_id') === (string) $c->id ? 'selected' : '' }}>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Status</label>
                <select name="tab" class="w-full text-xs border-slate-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-2">
                    @foreach($statusOptions as $tabKey => $tabLabel)
                        <option value="{{ $tabKey }}" {{ $currentTab === $tabKey ? 'selected' : '' }}>
                            {{ $tabLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">From Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}"
                       class="w-full text-xs border-slate-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-2">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">To Date</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}"
                       class="w-full text-xs border-slate-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-2">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Ref No, Design Code, Product..."
                       class="w-full text-xs border-slate-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 py-2">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                    Apply Filter
                </button>
                <a href="{{ route('admin.work_orders.craftsman-all') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-colors">
                    All (Reset)
                </a>
            </div>
        </div>
    </form>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Craftsmen</span>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $summary['total_craftsmen'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Grouped Rows</span>
            <div class="text-2xl font-bold text-indigo-600 mt-1">{{ $summary['total_groups'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Total Work Orders</span>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ $summary['total_orders'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-semibold text-slate-500 uppercase">Total Quantity</span>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $summary['total_quantity'] }}</div>
        </div>
    </div>

    <!-- Grouped Craftsman Sections -->
    @if($groupedByCraftsman->isEmpty())
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-10 text-center text-slate-400 text-sm">
            No work orders found for the selected criteria.
        </div>
    @else
        <div class="space-y-6">
            @foreach($groupedByCraftsman as $craftsmanGroup)
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="font-bold text-base">{{ $craftsmanGroup['craftsman_name'] }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-700 text-slate-200">
                                {{ $craftsmanGroup['group_count'] }} {{ $craftsmanGroup['group_count'] === 1 ? 'Design Group' : 'Design Groups' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-4 text-xs text-slate-300">
                            <span>Orders: <strong class="text-white">{{ $craftsmanGroup['order_count'] }}</strong></span>
                            <span>Total Qty: <strong class="text-amber-400">{{ $craftsmanGroup['total_quantity'] }}</strong></span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold">#</th>
                                    <th class="px-4 py-3 text-left font-bold">Reference No</th>
                                    <th class="px-4 py-3 text-left font-bold">Product Name</th>
                                    <th class="px-4 py-3 text-left font-bold">Design Nickname</th>
                                    <th class="px-4 py-3 text-left font-bold">Design Code</th>
                                    <th class="px-4 py-3 text-center font-bold">Design Orders</th>
                                    <th class="px-4 py-3 text-center font-bold">Design Total Qty</th>
                                    <th class="px-4 py-3 text-right font-bold">Weight (g)</th>
                                    <th class="px-4 py-3 text-left font-bold">Size</th>
                                    <th class="px-4 py-3 text-left font-bold">Order Type</th>
                                    <!-- <th class="px-4 py-3 text-left font-bold">Length</th> -->
                                    <th class="px-4 py-3 text-center font-bold">WO Count</th>
                                    <th class="px-4 py-3 text-center font-bold">Qty</th>
                                    <th class="px-4 py-3 text-left font-bold">Date</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white">
                                @foreach($craftsmanGroup['rows'] as $row)
                                    <tr class="hover:bg-slate-50/80 transition-colors {{ $row['is_repeat_design_code'] ? 'border-t border-slate-100' : 'border-t border-slate-300' }}">
                                        <td class="px-4 py-3 text-slate-400 font-medium">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-3 font-mono font-semibold text-slate-800 max-w-xs break-words">{{ $row['reference_numbers'] }}</td>
                                        <td class="px-4 py-3 text-slate-700 font-medium">{{ $row['display_product_names'] }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $row['display_design_nicknames'] }}</td>
                                        <td class="px-4 py-3 font-mono font-bold text-indigo-700">{{ $row['display_design_code'] }}</td>
                                        <td class="px-4 py-3 text-center">
                                            @if($row['display_design_order_count'] !== null)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">
                                                    {{ $row['display_design_order_count'] }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold text-indigo-700">
                                            {{ $row['display_design_total_quantity'] ?? '' }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-slate-800">{{ $row['target_weight'] }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $row['size'] }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $row['order_type'] }}</td>
                                        <!-- <td class="px-4 py-3 text-slate-700">{{ $row['length'] }}</td> -->
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                                {{ $row['order_count'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold text-emerald-700">{{ $row['total_quantity'] }}</td>
                                        <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $row['date_display'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
