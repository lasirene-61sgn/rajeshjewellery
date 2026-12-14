@extends('layouts.admin')

@section('title', 'Work Orders')

@section('content')
@php
    $rawSearch = (string) request('search', '');
    $activeRefNumbers = [];
    if ($rawSearch !== '') {
        $activeRefNumbers = array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $rawSearch))));
    }
@endphp
<div x-data="workOrderManager()" class="space-y-6">

    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Work Orders</h1>
            <p class="text-sm text-slate-500">Track jewelry fabrication, allocate craftsmen, and approve finished pieces.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.work_orders.craftsman-all', array_filter(array_merge(request()->only(['craftsman_id', 'from_date', 'to_date', 'search', 'design_code', 'product_name']), ['tab' => $currentTab !== 'all' ? $currentTab : null]))) }}"
               class="inline-flex items-center px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Craftsman All
            </a>

            <form method="POST" action="{{ route('admin.work_orders.export') }}" class="inline">
                @csrf
                <input type="hidden" name="tab" value="{{ $currentTab }}">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                <input type="hidden" name="category" value="{{ request('category') }}">
                <input type="hidden" name="subcategory" value="{{ request('subcategory') }}">
                <input type="hidden" name="craftsman_id" value="{{ request('craftsman_id') }}">
                <input type="hidden" name="design_code" value="{{ request('design_code') }}">
                <input type="hidden" name="product_name" value="{{ request('product_name') }}">
                <input type="hidden" name="nickname" value="{{ request('nickname') }}">
                <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                @if(is_array(request('order_type')))
                    @foreach(request('order_type') as $ot)
                        <input type="hidden" name="order_type[]" value="{{ $ot }}">
                    @endforeach
                @elseif(request('order_type'))
                    <input type="hidden" name="order_type" value="{{ request('order_type') }}">
                @endif
                <template x-for="id in selectedOrders" :key="id">
                    <input type="hidden" name="order_ids[]" :value="id">
                </template>
                <button type="submit" class="inline-flex items-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export Excel</span>
                    <span x-show="selectedOrders.length > 0" class="ml-1.5 px-1.5 py-0.5 text-xs bg-emerald-800 text-white rounded-full font-bold" x-text="selectedOrders.length"></span>
                </button>
            </form>

            <a href="{{ route('admin.work_orders.import.form') }}" class="inline-flex items-center px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                Import Excel / CSV
            </a>
            <a href="{{ route('admin.work_orders.create', ['back_url' => request()->fullUrl()]) }}" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Create Work Order
            </a>
        </div>
    </div>

    <!-- Status Tabs -->
    <div class="border-b border-slate-200">
        <nav class="flex space-x-2 overflow-x-auto pb-1" aria-label="Tabs">
            @php
                $tabs = [
                    'all' => [
                        'label' => 'All Orders',
                        'count' => $counts['all'],
                        'dot' => 'bg-slate-400',
                        'active' => 'border-slate-800 text-slate-900 bg-slate-50',
                        'badge_active' => 'bg-slate-900 text-white',
                    ],
                    'pending' => [
                        'label' => 'Pending',
                        'count' => $counts['pending'],
                        'dot' => 'bg-amber-400',
                        'active' => 'border-amber-400 text-amber-900 bg-amber-50/80',
                        'badge_active' => 'bg-amber-400 text-slate-900 font-bold',
                    ],
                    'allocated' => [
                        'label' => 'Allocated',
                        'count' => $counts['allocated'],
                        'dot' => 'bg-sky-500',
                        'active' => 'border-sky-500 text-sky-900 bg-sky-50/80',
                        'badge_active' => 'bg-sky-500 text-white font-bold',
                    ],
                    'in_process' => [
                        'label' => 'In Process',
                        'count' => $counts['in_process'],
                        'dot' => 'bg-orange-500',
                        'active' => 'border-orange-500 text-orange-900 bg-orange-50/80',
                        'badge_active' => 'bg-orange-500 text-orange font-bold',
                    ],
                    
                    'for_approval' => [
                        'label' => 'For Approval',
                        'count' => $counts['for_approval'],
                        'dot' => 'bg-indigo-500 animate-pulse',
                        'active' => 'border-indigo-500 text-indigo-900 bg-indigo-50/80',
                        'badge_active' => 'bg-indigo-500 text-white font-bold',
                    ],
                    'partially_completed' => [
                        'label' => 'Partially Completed',
                        'count' => $counts['partially_completed'],
                        'dot' => 'bg-purple-500',
                        'active' => 'border-purple-600 text-purple-900 bg-purple-50/80',
                        'badge_active' => 'bg-purple-600 text-white font-bold',
                    ],
                    'completed' => [
                        'label' => 'Completed',
                        'count' => $counts['completed'],
                        'dot' => 'bg-emerald-500',
                        'active' => 'border-emerald-500 text-emerald-900 bg-emerald-50/80',
                        'badge_active' => 'bg-emerald-500 text-white font-bold',
                    ],
                    'rejected' => [
                        'label' => 'Rejected',
                        'count' => $counts['rejected'],
                        'dot' => 'bg-rose-500',
                        'active' => 'border-rose-500 text-rose-900 bg-rose-50/80',
                        'badge_active' => 'bg-rose-500 text-white font-bold',
                    ],
                    
                    'returned' => [
                        'label' => 'Returned',
                        'count' => $counts['returned'],
                        'dot' => 'bg-red-500',
                        'active' => 'border-red-500 text-red-900 bg-rose-50/80',
                        'badge_active' => 'bg-red-500 text-white font-bold',
                    ],
                    
                    
                    'overdue' => [
                        'label' => 'Overdue',
                        'count' => $counts['overdue'],
                        'dot' => 'bg-red-600',
                        'active' => 'border-red-600 text-red-900 bg-red-50/80',
                        'badge_active' => 'bg-red-600 text-white font-bold',
                    ],
                ];
            @endphp

            @foreach($tabs as $key => $tab)
                <a href="{{ request()->fullUrlWithQuery(['tab' => $key, 'page' => 1]) }}"
                   class="inline-flex items-center px-4 py-2.5 rounded-t-lg text-sm font-medium transition-all border-b-2 whitespace-nowrap {{ $currentTab === $key ? ($tab['active'] . ' font-bold') : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
                    <span class="w-2.5 h-2.5 rounded-full mr-2 shrink-0 {{ $tab['dot'] }}"></span>
                    {{ $tab['label'] }}
                    <span class="ml-2 px-2 py-0.5 text-xs rounded-full {{ $currentTab === $key ? ($tab['badge_active'] . ' font-bold') : 'bg-slate-100 text-slate-600' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </nav>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form id="workOrdersFilterForm" method="GET" action="{{ route('admin.work_orders.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <input type="hidden" name="tab" value="{{ $currentTab }}">
            <input type="hidden" name="per_page" value="{{ $perPage }}">

            <!-- Keyword & Multi-Ref Search (Box Type with X Mark) -->
            <div class="lg:col-span-2">
                <div class="flex items-center justify-between mb-1">
                    <div class="flex items-center gap-1.5">
                        <label class="block text-2xs uppercase font-bold text-slate-500">Search</label>
                        <span x-show="refNumbers.length > 0" class="px-2 py-0.5 rounded-full text-3xs font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200" x-text="refNumbers.length + (refNumbers.length === 1 ? ' Ref No' : ' Ref Nos')"></span>
                    </div>
                    <button type="button" @click="openMultiRefModal()" class="text-3xs font-bold text-indigo-600 hover:text-indigo-800 hover:underline inline-flex items-center gap-1 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                        <span>Multi Ref Search</span>
                    </button>
                </div>

                <!-- Interactive Box / Tag Container -->
                <div class="min-h-[38px] p-1.5 border border-slate-300 rounded-lg bg-white focus-within:ring-2 focus-within:ring-indigo-500 focus-within:border-indigo-500 flex flex-wrap items-center gap-1.5 transition-all">
                    <!-- Render each tag box with 'x' mark -->
                    <template x-for="(ref, index) in refNumbers" :key="index">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-indigo-50 text-indigo-900 border border-indigo-200 rounded-md text-xs font-mono font-bold shadow-2xs">
                            <span x-text="ref"></span>
                            <button type="button" @click="removeRefNumber(index, true)" title="Remove this ref" class="text-indigo-400 hover:text-rose-600 hover:bg-indigo-100 rounded p-0.5 transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </span>
                    </template>

                    <!-- Typing input -->
                    <input type="text"
                           x-ref="newRefInput"
                           x-model="newRefInput"
                           @keydown.enter.prevent="addRefNumberAndSearch()"
                           @keydown.comma.prevent="addRefNumber()"
                           @paste="handleRefPaste($event)"
                           :placeholder="refNumbers.length === 0 ? 'Type Ref No, Order No, Code... (Enter to add)' : 'Add more...'"
                           class="flex-1 min-w-[130px] border-0 p-1 text-xs focus:ring-0 focus:outline-none bg-transparent text-slate-800 placeholder-slate-400">

                    <!-- Clear All button -->
                    <button type="button" x-show="refNumbers.length > 0" @click="clearAllRefNumbers(true)" title="Clear all ref numbers" class="text-slate-400 hover:text-rose-600 p-1 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Hidden input submitted with the form -->
                <input type="hidden" id="workOrderSearchInput" name="search" :value="searchQueryValue">
            </div>

            <!-- Category Searchable Dropdown -->
            <!-- <div class="relative" x-data="{ open: false, selected: '{{ request('category') }}' }">
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Category</label>
                <button type="button" @click="open = !open" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white text-left flex items-center justify-between hover:border-indigo-400 transition-colors focus:ring-2 focus:ring-indigo-500">
                    <span x-text="selected || 'All Categories'" class="truncate" :class="selected ? 'text-slate-800 font-medium' : 'text-slate-400'"></span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <input type="hidden" name="category" :value="selected">
                <div x-show="open" @click.away="open = false" x-transition class="absolute z-30 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-auto">
                    <div class="sticky top-0 bg-white p-2 border-b border-slate-100">
                        <input type="text" x-model="categorySearch" placeholder="Search category..." class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="py-1">
                        <button type="button" @click="selected = ''; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50 text-slate-600">All Categories</button>
                        <template x-for="category in filteredCategories" :key="category">
                            <button type="button" @click="selected = category; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50" :class="selected === category ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700'" x-text="category"></button>
                        </template>
                    </div>
                </div>
            </div> -->

            <!-- Subcategory Searchable Dropdown -->
            <!-- <div class="relative" x-data="{ open: false, selected: '{{ request('subcategory') }}' }">
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Subcategory</label>
                <button type="button" @click="open = !open" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white text-left flex items-center justify-between hover:border-indigo-400 transition-colors focus:ring-2 focus:ring-indigo-500">
                    <span x-text="selected || 'All Subcategories'" class="truncate" :class="selected ? 'text-slate-800 font-medium' : 'text-slate-400'"></span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <input type="hidden" name="subcategory" :value="selected">
                <div x-show="open" @click.away="open = false" x-transition class="absolute z-30 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-auto">
                    <div class="sticky top-0 bg-white p-2 border-b border-slate-100">
                        <input type="text" x-model="subcategorySearch" placeholder="Search subcategory..." class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="py-1">
                        <button type="button" @click="selected = ''; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50 text-slate-600">All Subcategories</button>
                        <template x-for="subcat in filteredSubcategories" :key="subcat">
                            <button type="button" @click="selected = subcat; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50" :class="selected === subcat ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700'" x-text="subcat"></button>
                        </template>
                    </div>
                </div>
            </div> -->

            <!-- Craftsman Searchable Dropdown -->
            <div class="relative" x-data="{ open: false, selected: '{{ request('craftsman_id') }}', get selectedName() { if(!this.selected) return ''; const c = @js($craftsmen ?? []).find(c => c.id == this.selected); return c ? c.name : ''; } }">
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Craftsman</label>
                <button type="button" @click="open = !open" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white text-left flex items-center justify-between hover:border-indigo-400 transition-colors focus:ring-2 focus:ring-indigo-500">
                    <span x-text="selectedName || 'All Craftsmen'" class="truncate" :class="selected ? 'text-slate-800 font-medium' : 'text-slate-400'"></span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <input type="hidden" name="craftsman_id" :value="selected">
                <div x-show="open" @click.away="open = false" x-transition class="absolute z-30 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-auto">
                    <div class="sticky top-0 bg-white p-2 border-b border-slate-100">
                        <input type="text" x-model="craftsmanSearch" placeholder="Search craftsman..." class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="py-1">
                        <button type="button" @click="selected = ''; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50 text-slate-600">All Craftsmen</button>
                        <template x-for="craftsman in filteredCraftsmen" :key="craftsman.id">
                            <button type="button" @click="selected = craftsman.id; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50" :class="selected == craftsman.id ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700'" x-text="craftsman.name"></button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Design Code Searchable Dropdown -->
            <div class="relative" x-data="{ open: false, selected: '{{ request('design_code') }}' }">
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Design Code</label>
                <button type="button" @click="open = !open" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white text-left flex items-center justify-between hover:border-indigo-400 transition-colors focus:ring-2 focus:ring-indigo-500">
                    <span x-text="selected || 'All Design Codes'" class="truncate" :class="selected ? 'text-slate-800 font-medium' : 'text-slate-400'"></span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <input type="hidden" name="design_code" :value="selected">
                <div x-show="open" @click.away="open = false" x-transition class="absolute z-30 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-auto">
                    <div class="sticky top-0 bg-white p-2 border-b border-slate-100">
                        <input type="text" x-model="designCodeSearch" placeholder="Search code..." class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="py-1">
                        <button type="button" @click="selected = ''; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50 text-slate-600">All Design Codes</button>
                        <template x-for="dc in filteredDesignCodes" :key="dc.code">
                            <button type="button" @click="selected = dc.code; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50" :class="selected === dc.code ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700'" x-text="dc.code"></button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Product Name Searchable Dropdown -->
            <div class="relative" x-data="{ open: false, selected: '{{ request('product_name') }}' }">
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Product Name</label>
                <button type="button" @click="open = !open" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white text-left flex items-center justify-between hover:border-indigo-400 transition-colors focus:ring-2 focus:ring-indigo-500">
                    <span x-text="selected || 'All Products'" class="truncate" :class="selected ? 'text-slate-800 font-medium' : 'text-slate-400'"></span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <input type="hidden" name="product_name" :value="selected">
                <div x-show="open" @click.away="open = false" x-transition class="absolute z-30 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-auto">
                    <div class="sticky top-0 bg-white p-2 border-b border-slate-100">
                        <input type="text" x-model="productNameSearch" placeholder="Search product..." class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="py-1">
                        <button type="button" @click="selected = ''; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50 text-slate-600">All Products</button>
                        <template x-for="pname in filteredProductNames" :key="pname">
                            <button type="button" @click="selected = pname; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50" :class="selected === pname ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700'" x-text="pname"></button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Order Type Multi-Select Searchable Dropdown -->
            <div class="relative" x-data="{
                open: false,
                selected: @js($selectedOrderTypes ?? []),
                toggle(val) {
                    if (this.selected.includes(val)) {
                        this.selected = this.selected.filter(item => item !== val);
                    } else {
                        this.selected.push(val);
                    }
                },
                clearAll() {
                    this.selected = [];
                },
                get displayText() {
                    if (this.selected.length === 0) return 'All Order Types';
                    if (this.selected.length === 1) return this.selected[0];
                    return this.selected.length + ' Types Selected';
                }
            }">
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Order Type</label>
                <button type="button" @click="open = !open" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white text-left flex items-center justify-between hover:border-indigo-400 transition-colors focus:ring-2 focus:ring-indigo-500">
                    <span x-text="displayText" class="truncate" :class="selected.length > 0 ? 'text-slate-800 font-medium' : 'text-slate-400'"></span>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <span x-show="selected.length > 0" class="px-1.5 py-0.5 text-3xs font-bold bg-indigo-100 text-indigo-700 rounded-full" x-text="selected.length"></span>
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>
                <template x-for="ot in selected" :key="ot">
                    <input type="hidden" name="order_type[]" :value="ot">
                </template>
                <div x-show="open" @click.away="open = false" x-transition class="absolute z-30 w-full min-w-[200px] mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-auto">
                    <div class="sticky top-0 bg-white p-2 border-b border-slate-100 flex items-center justify-between gap-1 z-10">
                        <input type="text" x-model="orderSearch" placeholder="Search order type..." class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500">
                        <button type="button" x-show="selected.length > 0" @click="clearAll()" class="text-2xs text-rose-600 hover:text-rose-800 hover:bg-rose-50 px-2 py-1 rounded font-semibold whitespace-nowrap">Clear</button>
                    </div>
                    <div class="py-1">
                        <div class="px-3 py-1.5 flex items-center justify-between text-2xs text-slate-400 uppercase font-semibold border-b border-slate-100">
                            <span>Select Multiple</span>
                            <button type="button" x-show="selected.length > 0" @click="clearAll()" class="text-indigo-600 hover:underline">Reset</button>
                        </div>
                        <template x-if="filteredOrderType.length === 0">
                            <div class="px-3 py-2 text-xs text-slate-400">No order types found</div>
                        </template>
                        <template x-for="ot in filteredOrderType" :key="ot">
                            <label class="w-full px-3 py-2 flex items-center gap-2 text-xs hover:bg-indigo-50 cursor-pointer select-none transition-colors" :class="selected.includes(ot) ? 'bg-indigo-50/70 text-indigo-900 font-semibold' : 'text-slate-700'">
                                <input type="checkbox" :value="ot" :checked="selected.includes(ot)" @change="toggle(ot)" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span x-text="ot" class="truncate flex-1"></span>
                                <template x-if="ot.toLowerCase() === 'returned'">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-3xs font-bold bg-rose-100 text-rose-700 rounded">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Status
                                    </span>
                                </template>
                            </label>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Nickname Searchable Dropdown -->
            <div class="relative" x-data="{ open: false, selected: '{{ request('nickname') }}' }">
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Nickname</label>
                <button type="button" @click="open = !open" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white text-left flex items-center justify-between hover:border-indigo-400 transition-colors focus:ring-2 focus:ring-indigo-500">
                    <span x-text="selected || 'All Nicknames'" class="truncate" :class="selected ? 'text-slate-800 font-medium' : 'text-slate-400'"></span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <input type="hidden" name="nickname" :value="selected">
                <div x-show="open" @click.away="open = false" x-transition class="absolute z-30 w-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-auto">
                    <div class="sticky top-0 bg-white p-2 border-b border-slate-100">
                        <input type="text" x-model="nicknameSearch" placeholder="Search nickname..." class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="py-1">
                        <button type="button" @click="selected = ''; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50 text-slate-600">All Nicknames</button>
                        <template x-for="nickname in filteredNicknames" :key="nickname">
                            <button type="button" @click="selected = nickname; open = false" class="w-full px-3 py-2 text-left text-xs hover:bg-indigo-50" :class="selected === nickname ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700'" x-text="nickname"></button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Date Filters (Filter by Created Date) -->
            <div>
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Created Date From</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="w-full px-3 py-2 text-xs border rounded-lg focus:ring-2 focus:ring-indigo-500 border-slate-300">
            </div>

            <div>
                <label class="block text-2xs uppercase font-bold text-slate-500 mb-1">Created Date To</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="w-full px-3 py-2 text-xs border rounded-lg focus:ring-2 focus:ring-indigo-500 border-slate-300">
            </div>

            <!-- Filter Buttons -->
            <div class="lg:col-span-4 flex items-end gap-2 pt-1">
                <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-black text-white text-xs font-semibold rounded-lg transition-colors">
                    Apply Filters
                </button>
                @if(request()->anyFilled(['search', 'reference_no', 'category', 'subcategory', 'craftsman_id', 'design_code', 'nickname', 'order_type', 'product_name', 'from_date', 'to_date']))
                    <a href="{{ route('admin.work_orders.index', ['tab' => $currentTab, 'per_page' => $perPage]) }}" class="px-3 py-2 text-slate-600 hover:bg-slate-100 rounded-lg text-xs font-medium">
                        Reset Filters
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Bulk Actions Bar -->
    <div x-show="selectedOrders.length > 0" x-cloak class="p-3 bg-indigo-50 border border-indigo-200 rounded-xl flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="flex items-center text-xs font-semibold text-indigo-900">
            <span x-text="selectedOrders.length" class="mr-1 font-bold text-sm"></span> orders selected
        </div>
        <div class="flex flex-wrap items-center gap-4">
            @if(in_array($currentTab, ['pending', 'returned', 'rejected']))
                <form method="POST" action="{{ route('admin.work_orders.bulk-allocate') }}" class="flex flex-wrap items-center gap-2 border-r border-indigo-200 pr-4">
                    @csrf
                    <template x-for="id in selectedOrders" :key="id">
                        <input type="hidden" name="order_ids[]" :value="id">
                    </template>
                    
                    <select name="craftsman_id" required x-model="bulkCraftsmanId" class="px-3 py-1.5 border border-indigo-300 rounded-lg text-xs bg-white focus:ring-2 focus:ring-indigo-500">
                        <option value="">-- Choose Craftsman --</option>
                        @foreach($craftsmen as $craftsman)
                            <option value="{{ $craftsman->id }}">{{ $craftsman->name }} ({{ $craftsman->mobile }})</option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-1">
                        <label class="text-2xs uppercase font-bold text-indigo-900">Due Date:</label>
                        <input type="date" name="due_date" class="px-2 py-1.5 border border-indigo-300 rounded-lg text-xs bg-white focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold">
                        {{ $currentTab === 'rejected' ? 'Reallocate Selected' : 'Allocate Selected' }}
                    </button>
                </form>
            @endif

            @if($currentTab === 'pending')
                <button type="button" @click="openBulkRejectModal()" class="inline-flex items-center px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold shadow-sm transition-colors">
                    <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Bulk Reject
                </button>
            @endif

            <form method="POST" action="{{ route('admin.work_orders.bulk-print') }}" class="flex items-center" target="_blank">
                @csrf
                <template x-for="id in selectedOrders" :key="id">
                    <input type="hidden" name="order_ids[]" :value="id">
                </template>
                <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-semibold shadow-sm">
                    Bulk Print
                </button>
            </form>

            <form method="POST" action="{{ route('admin.work_orders.bulk-export') }}" class="flex items-center">
                @csrf
                <template x-for="id in selectedOrders" :key="id">
                    <input type="hidden" name="order_ids[]" :value="id">
                </template>
                <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-sm transition-colors">
                    <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Export Excel (<span x-text="selectedOrders.length"></span>)
                </button>
            </form>

            
            @if(in_array($currentTab, ['allocated', 'in_process', 'partially_completed', 'for_approval']))
                <form method="POST" action="{{ route('admin.work_orders.bulk-complete') }}" onsubmit="return confirm('Are you sure you want to mark the selected orders as completed?')" class="flex items-center">
                    @csrf
                    <template x-for="id in selectedOrders" :key="id">
                        <input type="hidden" name="order_ids[]" :value="id">
                    </template>
                    <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-sm">
                        Bulk Complete
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="p-4 w-4">
                            <input type="checkbox" @change="toggleSelectAll($event)" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        </th>
                        <th class="px-3 py-3.5 whitespace-nowrap">S.No</th>
                        <th class="px-4 py-3.5">Image</th>
                        <th class="px-4 py-3.5">Ref No</th>
                        <th class="px-4 py-3.5">Order No</th>
                        <th class="px-4 py-3.5">Product & Design Code (Nickname)</th>
                        <th class="px-4 py-3.5">Weight</th>
                        <th class="px-4 py-3.5">Length</th>
                        <th class="px-4 py-3.5 min-w-[145px]">Qty & Progress</th>
                        <th class="px-4 py-3.5">Craftsman</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Created Date</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($workOrders as $order)
                        <tr class="hover:bg-slate-50 transition-colors {{ $order->status === 'returned' ? 'bg-rose-50/30' : '' }}">
                            <td class="p-4">
                                <input type="checkbox" :value="{{ $order->id }}" x-model="selectedOrders" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </td>

                            <td class="px-3 py-3 whitespace-nowrap">
                                @if($order->craftsman_serial_no)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded font-mono text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        #{{ $order->craftsman_serial_no }}
                                    </span>
                                @else
                                    <span class="text-slate-400 font-mono text-xs">-</span>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                <div class="relative w-12 h-12">
                                    @if($order->design_image)
                                        <img @click="openImageModal('{{ asset('storage/' . $order->design_image) }}', {{ ($order->has_seal || stripos((string)$order->reference_no, 'ESO') !== false || !empty($order->seal)) ? 'true' : 'false' }}, {{ ($order->is_reorder || $order->status === 'returned' || ($order->return_count ?? 0) > 0) ? 'true' : 'false' }})" src="{{ asset('storage/' . $order->design_image) }}" alt="Design" class="w-12 h-12 object-cover rounded-lg border border-slate-200 shadow-sm cursor-pointer hover:opacity-80 transition-opacity">
                                    @else
                                        <div class="w-12 h-12 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 text-xs font-medium border border-slate-200">
                                            N/A
                                        </div>
                                    @endif
                                    @if($order->is_reorder || $order->status === 'returned' || ($order->return_count ?? 0) > 0)
                                        <span class="absolute -top-1.5 -left-1.5 bg-red-600 text-white text-[7px] font-black px-1 py-0.5 rounded shadow leading-none uppercase tracking-wider border border-white z-10">
                                            REORDER
                                        </span>
                                    @endif
                                    @if($order->has_seal || stripos((string)$order->reference_no, 'ESO') !== false || !empty($order->seal))
                                        <span class="absolute -top-1 -right-1 bg-amber-500 text-white text-[8px] font-black px-1 py-0.5 rounded shadow leading-none uppercase tracking-wider border border-white">
                                            916
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <!-- <div class="font-bold text-slate-900 font-mono">{{ $order->work_order_no }}</div> -->
                                @if($order->reference_no)
                                    <div class="font-bold text-slate-900 font-mono">{{ $order->reference_no }}</div>
                                @endif
                                <!-- @if($order->has_seal)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 mt-1">
                                        <svg class="w-2.5 h-2.5 mr-1 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                        916 SEAL
                                    </span>
                                @endif -->
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 font-mono">{{ $order->work_order_no }}</div>
                                <!-- @if($order->reference_no)
                                    <div class="font-bold text-slate-900 font-mono">Ref: {{ $order->reference_no }}</div>
                                @endif -->
                                <!-- @if($order->has_seal)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 mt-1">
                                        <svg class="w-2.5 h-2.5 mr-1 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                        916 SEAL
                                    </span>
                                @endif -->
                            </td>

                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ $order->product_name }}</div>
                                <div class="text-xs font-mono font-semibold text-indigo-600 flex items-center gap-1 mt-0.5">
                                    <span>{{ $order->design_code }}</span>
                                    @if($order->effective_nickname)
                                        <span class="font-sans text-slate-500 font-normal">
                                            ({{ $order->effective_nickname }})
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ number_format($order->target_weight, 3) }}g</div>
                                <!-- <div class="text-xs text-slate-400">{{ $order->quantity }} {{ $order->unit_type }}</div> -->
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ ($order->size) }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 text-xs">
                                        <span class="text-slate-400">Total:</span>
                                        <span class="font-bold text-slate-800">{{ $order->quantity }}</span>
                                        <span class="text-slate-300">|</span>
                                        <span class="text-slate-400">Bal:</span>
                                        <span class="font-bold {{ $order->balance_quantity > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                            {{ $order->balance_quantity }}
                                        </span>
                                    </div>

                                    @if($order->status !== 'completed')
                                        <form method="POST" action="{{ route('admin.work_orders.update-quantity', $order) }}" class="flex items-center gap-1 mt-1">
                                            @csrf
                                            <span class="text-2xs text-slate-400 font-medium">Done:</span>
                                            <input type="number" 
                                                   name="completed_quantity" 
                                                   value="{{ $order->completed_quantity ?? 0 }}" 
                                                   min="0" 
                                                   max="{{ $order->quantity }}"
                                                   title="Enter completed quantity (0 to {{ $order->quantity }})"
                                                   class="w-14 px-1.5 py-0.5 text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded shadow-2xs focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                                            <button type="submit" 
                                                    title="Save Completed Quantity" 
                                                    class="px-2 py-0.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded text-2xs font-bold shadow-2xs transition-colors">
                                                Save
                                            </button>
                                        </form>
                                    @else
                                        <div class="text-xs text-emerald-700 font-semibold flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            <span>Done: {{ $order->completed_quantity ?? $order->quantity }}</span>
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                @if($order->craftsman)
                                    <span class="font-medium text-slate-800 block">{{ $order->craftsman->name }}</span>
                                    @if($order->status === 'allocated')
                                        <form method="POST" action="{{ route('admin.work_orders.undo', $order) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-xs text-rose-600 hover:underline">Undo</button>
                                        </form>
                                    @elseif($order->status === 'rejected')
                                        <button type="button" @click="openReallocateModal({{ $order->id }}, '{{ $order->work_order_no }}', '{{ $order->design_code }}', {{ $order->craftsman_id ?? 'null' }}, '{{ addslashes(optional($order->craftsman)->name ?? '') }}', '{{ addslashes($order->reject_reason ?? '') }}')" class="text-xs font-bold text-indigo-600 hover:underline block mt-0.5">
                                            Reallocate
                                        </button>
                                    @endif
                                @else
                                    <button @click="openAllocateModal({{ $order->id }}, '{{ $order->work_order_no }}', '{{ $order->design_code }}')" class="text-xs font-semibold text-indigo-600 hover:underline">
                                        + Assign Craftsman
                                    </button>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                @php
                                    $statusConfig = [
                                        'pending'             => ['bg' => 'bg-amber-100 text-amber-700 border-amber-200', 'dot' => 'bg-amber-400', 'label' => 'Pending'],
                                        'allocated'           => ['bg' => 'bg-sky-50 text-sky-800 border-sky-200', 'dot' => 'bg-sky-500', 'label' => 'Allocated'],
                                        'in_process'          => ['bg' => 'bg-orange-50 text-orange-700 border-orange-200', 'dot' => 'bg-orange-500', 'label' => 'In process'],
                                        'partially_completed' => ['bg' => 'bg-purple-100 text-purple-800 border-purple-200 font-bold', 'dot' => 'bg-purple-500', 'label' => 'Partially Completed'],
                                        'for_approval'        => ['bg' => 'bg-indigo-50 text-indigo-800 border-indigo-200', 'dot' => 'bg-indigo-500 animate-pulse', 'label' => 'For approval'],
                                        'rejected'            => ['bg' => 'bg-rose-50 text-rose-700 border-rose-200 font-bold', 'dot' => 'bg-rose-500', 'label' => 'Rejected'],
                                        'returned'            => ['bg' => 'bg-red-50 text-red-800 border-red-200 font-bold', 'dot' => 'bg-red-500', 'label' => 'Returned'],
                                        'completed'           => ['bg' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'dot' => 'bg-emerald-500', 'label' => 'Completed'],
                                    ];
                                    $st = $statusConfig[$order->status] ?? ['bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-400', 'label' => ucfirst(str_replace('_', ' ', $order->status))];
                                @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $st['bg'] }}">
                                    <span class="w-2 h-2 rounded-full shrink-0 {{ $st['dot'] }}"></span>
                                    <span>{{ $st['label'] }}@if($order->status === 'returned') (x{{ $order->return_count }})@endif</span>
                                </span>
                                @if($order->status === 'rejected' && $order->reject_reason)
                                    <div class="mt-1 text-2xs text-rose-800 bg-rose-50 border border-rose-200 rounded px-1.5 py-1 max-w-[200px] break-words">
                                        <span class="font-bold">Reason:</span> {{ $order->reject_reason }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-xs">
                                <div class="font-medium text-slate-800">
                                    {{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d M Y') : '—' }}
                                </div>
                                <div class="text-2xs text-slate-400">
                                    {{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('h:i A') : '' }}
                                </div>
                            </td>

                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                @if(in_array($order->status, ['for_approval', 'partially_completed']))
                                    <form method="POST" action="{{ route('admin.work_orders.approve', $order) }}" class="inline" onsubmit="return confirm('Approve and mark this order fully completed?');">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold" title="Approve & Complete All">
                                            Approve All
                                        </button>
                                    </form>
                                @endif
                                
                                @if($order->status === 'for_approval' || ($order->status === 'completed' && \Carbon\Carbon::parse($order->approved_at ?? $order->updated_at)->addDays(60)->isFuture()))
                                    <button @click="openReturnModal({{ $order->id }}, '{{ $order->work_order_no }}')" class="px-2 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded text-xs font-semibold">
                                        Return
                                    </button>
                                @endif

                                @if($order->status === 'completed')
                                    <form method="POST" action="{{ route('admin.work_orders.undo-completion', $order) }}" class="inline" onsubmit="return confirm('Undo completion for this order? It will revert to in-process for rework.');">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded text-xs font-semibold" title="Undo Completion">
                                            Undo
                                        </button>
                                    </form>
                                @endif

                                @if($order->status === 'pending')
                                    <button type="button" @click="openSingleRejectModal({{ $order->id }}, '{{ $order->work_order_no }}')" class="px-2 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 hover:text-rose-800 border border-rose-200 rounded text-xs font-semibold transition-colors">
                                        Reject
                                    </button>
                                @endif

                                <a href="{{ route('admin.work_orders.print', $order) }}" target="_blank" class="text-slate-500 hover:text-slate-800 text-xs font-medium">
                                    Print
                                </a>

                                @if($order->status === 'rejected')
                                    <button type="button" @click="openReallocateModal({{ $order->id }}, '{{ $order->work_order_no }}', '{{ $order->design_code }}', {{ $order->craftsman_id ?? 'null' }}, '{{ addslashes(optional($order->craftsman)->name ?? '') }}', '{{ addslashes($order->reject_reason ?? '') }}')" class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-xs transition-colors">
                                        Reallocate
                                    </button>
                                @endif
                                <a href="{{ route('admin.work_orders.show', [$order, 'back_url' => request()->fullUrl()]) }}" class="text-slate-600 hover:text-indigo-600 text-xs font-medium">
                                    View
                                </a>

                                <a href="{{ route('admin.work_orders.edit', [$order, 'back_url' => request()->fullUrl()]) }}" class="text-indigo-600 hover:text-indigo-900 text-xs font-medium">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="px-6 py-12 text-center text-slate-400">
                                No work orders found matching this filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <form method="GET" action="{{ route('admin.work_orders.index') }}" class="flex items-center gap-2 text-xs text-slate-500">
                @foreach(request()->except(['per_page', 'page']) as $name => $val)
                    @if(is_array($val))
                        @foreach($val as $item)
                            <input type="hidden" name="{{ $name }}[]" value="{{ $item }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $name }}" value="{{ $val }}">
                    @endif
                @endforeach
                <span>Show:</span>
                <select name="per_page" onchange="this.form.submit()" class="border border-slate-300 rounded px-2 py-1 bg-white text-xs font-semibold text-slate-700">
                    @foreach($allowedPerPage as $limit)
                        <option value="{{ $limit }}" {{ (int) $perPage === $limit ? 'selected' : '' }}>{{ $limit }}</option>
                    @endforeach
                </select>
                <span>entries per page</span>
            </form>

            <div>
                {{ $workOrders->links() }}
            </div>
        </div>
    </div>

    <!-- Modal: Allocate -->
    <div x-show="allocateModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.outside="allocateModalOpen = false" class="bg-white rounded-xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-800 mb-2">Allocate Work Order</h3>
            <p class="text-xs text-slate-500 mb-4">Assign Order <span class="font-bold font-mono text-indigo-600" x-text="selectedOrderNo"></span> to a craftsman.</p>
            
            <form :action="'/admin/work-orders/' + selectedOrderId + '/allocate'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Select Craftsman *</label>
                    <select name="craftsman_id" required x-model="selectedCraftsmanId" class="w-full px-3 py-2 border rounded-lg text-sm bg-white">
                        <option value="">-- Choose Craftsman --</option>
                        @foreach($craftsmen as $craftsman)
                            <option value="{{ $craftsman->id }}">{{ $craftsman->name }} ({{ $craftsman->mobile }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="allocateModalOpen = false" class="px-4 py-2 text-xs text-slate-600 hover:bg-slate-100 rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-xs bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg">Confirm Allocation</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Reallocate -->
    <div x-show="reallocateModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.outside="reallocateModalOpen = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Reallocate Work Order</h3>
                    <p class="text-xs text-slate-500 font-mono" x-text="'#' + reallocateOrderNo"></p>
                </div>
                <button type="button" @click="reallocateModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <!-- Previous Rejection Details -->
            <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl space-y-1.5">
                <div class="text-xs font-bold text-rose-800 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                    <span>Rejected By:</span>
                    <span class="text-rose-900 font-extrabold" x-text="reallocatePreviousCraftsmanName || 'Admin'"></span>
                </div>
                <div class="text-xs text-rose-800 bg-white/70 p-2 rounded-lg border border-rose-200/60">
                    <span class="font-bold">Reason:</span>
                    <span x-text="reallocateRejectReason || 'No reason provided.'"></span>
                </div>
            </div>

            <form :action="'/admin/work-orders/' + reallocateOrderId + '/allocate'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                        Select New Craftsman <span class="text-rose-500">*</span>
                    </label>
                    <select name="craftsman_id" required x-model="reallocateCraftsmanId" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-indigo-500">
                        <option value="">-- Choose Another Craftsman --</option>
                        @foreach($craftsmen as $craftsman)
                            <option value="{{ $craftsman->id }}" :disabled="reallocatePreviousCraftsmanId && reallocatePreviousCraftsmanId == {{ $craftsman->id }}">
                                {{ $craftsman->name }} ({{ $craftsman->mobile }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-2xs text-slate-400 mt-1">Previous craftsman is disabled to prevent accidental re-assignment.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">New Due Date (Optional)</label>
                    <input type="date" name="due_date" x-model="reallocateDueDate" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="reallocateModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-xs bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md transition-colors">Confirm Reallocation</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Reject (Single & Bulk) -->
    <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.outside="closeRejectModal()" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 flex items-center justify-center text-rose-600 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900" x-text="rejectIsBulk ? 'Bulk Reject Work Orders' : 'Reject Work Order'"></h3>
                        <p class="text-xs text-slate-500 font-mono" x-show="!rejectIsBulk" x-text="'#' + rejectOrderNo"></p>
                        <p class="text-xs text-slate-500 font-medium" x-show="rejectIsBulk" x-text="selectedOrders.length + ' pending order(s) selected'"></p>
                    </div>
                </div>
                <button type="button" @click="closeRejectModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed">
                <span x-show="rejectIsBulk">Are you sure you want to reject <span class="font-bold text-slate-900" x-text="selectedOrders.length"></span> selected pending order(s)? They will be moved to the Rejected tab and will not be visible in craftsman portal.</span>
                <span x-show="!rejectIsBulk">Are you sure you want to reject order <span class="font-bold text-slate-900" x-text="'#' + rejectOrderNo"></span>? It will be moved to the Rejected tab and will not be visible in craftsman portal.</span>
            </p>

            <form :action="rejectIsBulk ? '{{ route('admin.work_orders.bulk-reject') }}' : ('/admin/work-orders/' + rejectOrderId + '/reject')" method="POST" class="space-y-4">
                @csrf
                <template x-if="rejectIsBulk">
                    <div>
                        <template x-for="id in selectedOrders" :key="id">
                            <input type="hidden" name="order_ids[]" :value="id">
                        </template>
                    </div>
                </template>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                        Reason for Rejection <span class="text-slate-400 font-normal lowercase">(optional)</span>
                    </label>
                    <textarea name="reject_reason" x-model="rejectReason" rows="3" placeholder="e.g. Cancelled by customer, specifications invalid... (defaults to 'Rejected by Admin')" class="w-full text-xs rounded-xl border border-slate-300 p-3 focus:ring-2 focus:ring-rose-500 focus:border-rose-500 transition-colors"></textarea>
                    <p class="text-3xs text-slate-400 mt-1">If left blank, 'Rejected by Admin' will be saved automatically.</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="closeRejectModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-md transition-colors">
                        Confirm Rejection
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Return -->
    <div x-show="returnModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.outside="returnModalOpen = false" class="bg-white rounded-xl max-w-lg w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-rose-700 mb-1">Return Order for Rework</h3>
            <p class="text-xs text-slate-500 mb-4">Order <span class="font-bold font-mono text-slate-900" x-text="selectedOrderNo"></span> will be sent back to craftsman.</p>

            <form :action="'/admin/work-orders/' + selectedOrderId + '/return'" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">New Rework Due Date *</label>
                    <input type="date" name="return_due_date" required min="{{ date('Y-m-d') }}" class="w-full px-3 py-2 border rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Reason / Defect Description *</label>
                    <textarea name="return_reason" required rows="3" placeholder="Explain the defect or damage..." class="w-full px-3 py-2 border rounded-lg text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Defect Proof Image (Optional)</label>
                    <input type="file" name="return_image" accept="image/*" class="w-full text-xs text-slate-500">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="returnModalOpen = false" class="px-4 py-2 text-xs text-slate-600 hover:bg-slate-100 rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-xs bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg">Send Back to Craftsman</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Image Preview -->
    <div x-show="imageModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.outside="imageModalOpen = false" class="relative max-w-3xl w-full p-2">
            <button @click="imageModalOpen = false" class="absolute -top-10 right-0 text-white hover:text-slate-200 focus:outline-none">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
            <div class="relative">
                <img :src="selectedImageUrl" class="w-full h-auto max-h-[85vh] object-contain rounded-xl shadow-2xl">
                <template x-if="selectedImageIsReorder">
                    <span class="absolute top-4 left-1/2 -translate-x-1/2 bg-red-600 text-white font-black text-xs sm:text-sm px-4 py-1.5 rounded-lg shadow-xl uppercase tracking-widest border-2 border-white z-20 whitespace-nowrap">
                        REORDER
                    </span>
                </template>
                <template x-if="selectedImageHasSeal">
                    <span class="absolute top-4 left-4 bg-amber-500 text-white font-black text-xs sm:text-sm px-3 py-1.5 rounded-lg shadow-xl uppercase tracking-wider border-2 border-white">
                        916 SEAL
                    </span>
                </template>
            </div>
        </div>
    </div>

    <!-- Modal: Multi Ref Search -->
    <div x-show="multiRefModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.outside="closeMultiRefModal()" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-indigo-100 flex items-center justify-center text-indigo-600 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Search Multiple Reference Numbers</h3>
                        <p class="text-xs text-slate-500">Paste or type reference numbers from Excel, CSV, or a list</p>
                    </div>
                </div>
                <button type="button" @click="closeMultiRefModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                    Reference Numbers <span class="text-slate-400 font-normal lowercase">(one per line, comma or space separated)</span>
                </label>
                <textarea x-model="multiRefInput" rows="7" placeholder="e.g.&#10;REF-2026-001&#10;REF-2026-002&#10;REF-2026-003&#10;REF-2026-004" class="w-full text-xs font-mono rounded-xl border border-slate-300 p-3 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors"></textarea>
                <div class="flex items-center justify-between mt-1 text-2xs text-slate-500">
                    <div>
                        <span class="font-bold text-indigo-600" x-text="detectedRefTokens.length"></span>
                        <span x-text="detectedRefTokens.length === 1 ? ' reference number detected' : ' reference numbers detected'"></span>
                    </div>
                    <button type="button" x-show="multiRefInput.trim().length > 0" @click="multiRefInput = ''" class="text-rose-600 hover:underline">
                        Clear text
                    </button>
                </div>
            </div>

            <!-- Preview of detected tokens -->
            <template x-if="detectedRefTokens.length > 0">
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200 max-h-24 overflow-y-auto">
                    <div class="text-3xs uppercase font-bold text-slate-400 mb-1">Detected List Preview:</div>
                    <div class="flex flex-wrap gap-1">
                        <template x-for="(token, idx) in detectedRefTokens.slice(0, 20)" :key="idx">
                            <span class="px-1.5 py-0.5 bg-white border border-slate-200 rounded text-3xs font-mono font-medium text-slate-700" x-text="token"></span>
                        </template>
                        <template x-if="detectedRefTokens.length > 20">
                            <span class="text-3xs text-slate-500 font-medium py-0.5" x-text="'+ ' + (detectedRefTokens.length - 20) + ' more'"></span>
                        </template>
                    </div>
                </div>
            </template>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" @click="closeMultiRefModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                    Cancel
                </button>
                <button type="button" @click="applyMultiRefSearch()" :disabled="detectedRefTokens.length === 0" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold rounded-xl shadow-md transition-colors inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Apply & Search</span>
                    <span x-show="detectedRefTokens.length > 0" class="px-1.5 py-0.5 text-3xs bg-indigo-800 text-white rounded-full font-bold" x-text="detectedRefTokens.length"></span>
                </button>
            </div>
        </div>
    </div>

</div>

<script>
    function workOrderManager() {
        return {
            selectedOrders: [],
            allocateModalOpen: false,
            reallocateModalOpen: false,
            rejectModalOpen: false,
            rejectIsBulk: false,
            rejectOrderId: null,
            rejectOrderNo: '',
            rejectReason: '',
            reallocateOrderId: null,
            reallocateOrderNo: '',
            reallocateDesignCode: '',
            reallocatePreviousCraftsmanId: null,
            reallocatePreviousCraftsmanName: '',
            reallocateRejectReason: '',
            reallocateCraftsmanId: '',
            reallocateDueDate: '',
            returnModalOpen: false,
            imageModalOpen: false,
            selectedImageUrl: '',
            selectedImageHasSeal: false,
            selectedImageIsReorder: false,
            selectedOrderId: null,
            selectedOrderNo: '',
            selectedCraftsmanId: '',
            bulkCraftsmanId: '',
            designCodesMap: @js($designCodes->keyBy('code')),
            workOrdersMap: @js($workOrders->keyBy('id')),

            init() {
                this.$watch('selectedOrders', (value) => {
                    this.bulkCraftsmanId = '';
                    if (value.length === 0) return;
                    
                    let commonCraftsmanId = null;
                    
                    for (let i = 0; i < value.length; i++) {
                        const id = value[i];
                        const order = this.workOrdersMap[id];
                        if (!order) {
                            this.bulkCraftsmanId = '';
                            return;
                        }
                        
                        const code = order.design_code;
                        let cId = null;
                        if (code && this.designCodesMap[code] && this.designCodesMap[code].craftsmen && this.designCodesMap[code].craftsmen.length > 0) {
                            cId = this.designCodesMap[code].craftsmen[0].id;
                        }
                        
                        if (cId === null) {
                            this.bulkCraftsmanId = '';
                            return; 
                        }
                        
                        if (i === 0) {
                            commonCraftsmanId = cId;
                        } else if (commonCraftsmanId !== cId) {
                            this.bulkCraftsmanId = '';
                            return; 
                        }
                    }
                    
                    this.bulkCraftsmanId = commonCraftsmanId || '';
                });
            },

            // Searchable Dropdown States
            categorySearch: '',
            subcategorySearch: '',
            craftsmanSearch: '',
            designCodeSearch: '',
            productNameSearch: '',
            nicknameSearch: '',
            orderSearch: '',

            get filteredCategories() {
                const categories = @js($categories ?? []);
                if (!this.categorySearch) return categories;
                return categories.filter(cat => cat.toLowerCase().includes(this.categorySearch.toLowerCase()));
            },
            get filteredSubcategories() {
                const subcats = @js($subcategories ?? []);
                if (!this.subcategorySearch) return subcats;
                return subcats.filter(sub => sub.toLowerCase().includes(this.subcategorySearch.toLowerCase()));
            },
            get filteredCraftsmen() {
                const craftsmen = @js($craftsmen ?? []);
                if (!this.craftsmanSearch) return craftsmen;
                return craftsmen.filter(c => c.name.toLowerCase().includes(this.craftsmanSearch.toLowerCase()));
            },
            get filteredOrderType() {
                let orderTypes = [...(@js($orderTypes ?? []))];
                if (!orderTypes.some(ot => ot.toLowerCase() === 'returned')) {
                    orderTypes.push('Returned');
                }
                if(!this.orderSearch) return orderTypes;
                return orderTypes.filter(ot => ot.toLowerCase().includes(this.orderSearch.toLowerCase()));
            },
            get filteredDesignCodes() {
                const designCodes = @js($designCodes ?? []);
                if (!this.designCodeSearch) return designCodes;
                return designCodes.filter(dc => dc.code.toLowerCase().includes(this.designCodeSearch.toLowerCase()));
            },
            get filteredProductNames() {
                const productNames = @js($productNames ?? []);
                if (!this.productNameSearch) return productNames;
                return productNames.filter(p => p.toLowerCase().includes(this.productNameSearch.toLowerCase()));
            },
            get filteredNicknames() {
                const nicknames = @js($nicknames ?? []);
                if (!this.nicknameSearch) return nicknames;
                return nicknames.filter(nn => nn.toLowerCase().includes(this.nicknameSearch.toLowerCase()));
            },

            toggleSelectAll(e) {
                if (e.target.checked) {
                    this.selectedOrders = @json($workOrders->pluck('id'));
                } else {
                    this.selectedOrders = [];
                }
            },
            openReallocateModal(id, no, code, prevCraftsmanId, prevCraftsmanName, rejectReason) {
                this.reallocateOrderId = id;
                this.reallocateOrderNo = no;
                this.reallocateDesignCode = code;
                this.reallocatePreviousCraftsmanId = prevCraftsmanId;
                this.reallocatePreviousCraftsmanName = prevCraftsmanName;
                this.reallocateRejectReason = rejectReason;
                this.reallocateCraftsmanId = '';
                this.reallocateDueDate = '';
                this.reallocateModalOpen = true;
            },
            openAllocateModal(id, no, code) {
                this.selectedOrderId = id;
                this.selectedOrderNo = no;
                this.selectedCraftsmanId = '';
                
                if (code && this.designCodesMap[code] && this.designCodesMap[code].craftsmen && this.designCodesMap[code].craftsmen.length > 0) {
                    this.selectedCraftsmanId = this.designCodesMap[code].craftsmen[0].id;
                }
                
                this.allocateModalOpen = true;
            },
            openReturnModal(id, no) {
                this.selectedOrderId = id;
                this.selectedOrderNo = no;
                this.returnModalOpen = true;
            },
            openImageModal(url, hasSeal = false, isReorder = false) {
                this.selectedImageUrl = url;
                this.selectedImageHasSeal = hasSeal;
                this.selectedImageIsReorder = isReorder;
                this.imageModalOpen = true;
            },
            openSingleRejectModal(id, no) {
                this.rejectIsBulk = false;
                this.rejectOrderId = id;
                this.rejectOrderNo = no;
                this.rejectReason = '';
                this.rejectModalOpen = true;
            },
            openBulkRejectModal() {
                if (this.selectedOrders.length === 0) return;
                this.rejectIsBulk = true;
                this.rejectOrderId = null;
                this.rejectOrderNo = '';
                this.rejectReason = '';
                this.rejectModalOpen = true;
            },
            closeRejectModal() {
                this.rejectModalOpen = false;
                this.rejectIsBulk = false;
                this.rejectOrderId = null;
                this.rejectOrderNo = '';
                this.rejectReason = '';
            },

            // Interactive Multi-Ref Tag Box State
            refNumbers: @js($activeRefNumbers),
            newRefInput: '',
            get searchQueryValue() {
                if (this.refNumbers.length > 0) {
                    return this.refNumbers.join(', ');
                }
                return this.newRefInput.trim();
            },
            addRefNumber() {
                const raw = this.newRefInput.trim();
                if (!raw) return;
                const tokens = raw.split(/[\r\n,;]+/).map(t => t.trim()).filter(Boolean);
                tokens.forEach(t => {
                    if (!this.refNumbers.includes(t)) {
                        this.refNumbers.push(t);
                    }
                });
                this.newRefInput = '';
            },
            addRefNumberAndSearch() {
                this.addRefNumber();
                this.submitForm();
            },
            removeRefNumber(index, submit = true) {
                this.refNumbers.splice(index, 1);
                if (submit) {
                    this.submitForm();
                }
            },
            clearAllRefNumbers(submit = true) {
                this.refNumbers = [];
                this.newRefInput = '';
                if (submit) {
                    this.submitForm();
                }
            },
            handleRefPaste(e) {
                const pastedText = (e.clipboardData || window.clipboardData)?.getData('text');
                if (pastedText && (pastedText.includes('\n') || pastedText.includes('\r') || pastedText.includes(','))) {
                    e.preventDefault();
                    const tokens = pastedText.split(/[\r\n,;]+/).map(t => t.trim()).filter(Boolean);
                    tokens.forEach(t => {
                        if (!this.refNumbers.includes(t)) {
                            this.refNumbers.push(t);
                        }
                    });
                    this.newRefInput = '';
                }
            },
            submitForm() {
                this.$nextTick(() => {
                    const form = document.getElementById('workOrdersFilterForm');
                    if (form) {
                        form.submit();
                    }
                });
            },

            multiRefModalOpen: false,
            multiRefInput: '',
            get detectedRefTokens() {
                if (!this.multiRefInput) return [];
                const tokens = this.multiRefInput
                    .split(/[\r\n,;]+/)
                    .map(t => t.trim())
                    .filter(t => t.length > 0);
                if (tokens.length === 1 && tokens[0].includes(' ')) {
                    const spaceTokens = tokens[0].split(/\s+/).map(t => t.trim()).filter(t => t.length > 0);
                    if (spaceTokens.length > 1) {
                        return spaceTokens;
                    }
                }
                return tokens;
            },
            openMultiRefModal() {
                if (this.refNumbers.length > 0 && !this.multiRefInput) {
                    this.multiRefInput = this.refNumbers.join('\n');
                } else if (!this.multiRefInput) {
                    const currentSearch = @js(request('search', ''));
                    if (currentSearch) {
                        const currentTokens = currentSearch.split(/[\r\n,;]+/).map(t => t.trim()).filter(Boolean);
                        this.multiRefInput = currentTokens.length > 1 ? currentTokens.join('\n') : currentSearch;
                    }
                }
                this.multiRefModalOpen = true;
            },
            closeMultiRefModal() {
                this.multiRefModalOpen = false;
            },
            applyMultiRefSearch() {
                const tokens = this.detectedRefTokens;
                if (tokens.length > 0) {
                    tokens.forEach(t => {
                        if (!this.refNumbers.includes(t)) {
                            this.refNumbers.push(t);
                        }
                    });
                    this.multiRefInput = '';
                    this.multiRefModalOpen = false;
                    this.submitForm();
                } else {
                    this.multiRefModalOpen = false;
                }
            }
        }
    }
</script>
@endsection
