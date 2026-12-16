@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Properties', 'url' => route('properties.index')],
    ]
])

@section('content')
@php
    $currency = $settings['currency'] ?? 'UGX';
    $symbol = match($currency) {
        'GHS' => 'GH₵',
        'USD' => '$',
        'KES' => 'KSh',
        'EUR' => '€',
        default => 'UGX',
    };
    $allProperties = $properties ?? collect();
    $totalUnitsCount = $allProperties->sum(fn ($p) => ($p->units ?? collect())->count());
    $occupiedUnitsCount = $allProperties->sum(fn ($p) => ($p->units ?? collect())->where('status', 'occupied')->count());
@endphp

<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 rounded-2xl bg-gradient-to-r from-neutral-900 via-neutral-900 to-amber-950/30 border border-slate-200 dark:border-neutral-800 p-5 text-white">
        <div class="space-y-1">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/20 text-amber-400">
                Portfolio &amp; Unit Capacity
            </span>
            <h1 class="text-2xl font-bold tracking-tight">Properties &amp; Units</h1>
            <p class="text-xs text-neutral-400">Create properties, add single or multiple units at once, and host unlimited tenants per unit.</p>
        </div>

        <div class="grid grid-cols-3 gap-2.5 text-center shrink-0">
            <div class="px-3.5 py-2 rounded-xl bg-neutral-950/80 border border-neutral-800">
                <div class="text-base font-extrabold text-white">{{ $allProperties->count() }}</div>
                <div class="text-[10px] uppercase tracking-wider text-neutral-400">Properties</div>
            </div>
            <div class="px-3.5 py-2 rounded-xl bg-neutral-950/80 border border-neutral-800">
                <div class="text-base font-extrabold text-amber-400">{{ $totalUnitsCount }}</div>
                <div class="text-[10px] uppercase tracking-wider text-neutral-400">Units</div>
            </div>
            <div class="px-3.5 py-2 rounded-xl bg-neutral-950/80 border border-neutral-800">
                <div class="text-base font-extrabold text-emerald-400">{{ $occupiedUnitsCount }}</div>
                <div class="text-[10px] uppercase tracking-wider text-neutral-400">Active</div>
            </div>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-2xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-xs sm:text-sm text-emerald-700 dark:text-emerald-300 font-medium">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl bg-red-500/10 border border-red-500/30 p-4 text-xs text-red-700 dark:text-red-300 space-y-1">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 sm:p-6 space-y-4 shadow-sm h-fit">
            <div>
                <h2 class="text-base font-bold">Add Property</h2>
                <p class="text-xs text-slate-500 dark:text-neutral-400">Enter property name, street/plot address, and area.</p>
            </div>

            <form method="POST" action="{{ route('properties.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label for="prop_name" class="block font-semibold mb-1.5">Property Name</label>
                    <input id="prop_name" type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Kiganda Apartments" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="prop_address" class="block font-semibold mb-1.5">Address <span class="text-amber-500">*</span></label>
                        <input id="prop_address" type="text" name="address" value="{{ old('address') }}" required placeholder="e.g. Plot 14 Kiganda Road" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                    <div>
                        <label for="prop_location" class="block font-semibold mb-1.5">Location / Area</label>
                        <input id="prop_location" type="text" name="location" value="{{ old('location') }}" placeholder="e.g. Kireka, Kampala" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                    </div>
                </div>

                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 text-neutral-950 font-bold hover:bg-amber-400 transition-colors">
                    Save Property
                </button>
            </form>
        </div>

        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 sm:p-6 space-y-4 shadow-sm h-fit">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold">Add Units</h2>
                    <p class="text-xs text-slate-500 dark:text-neutral-400">Add one or many units at once. Each unit supports unlimited tenants.</p>
                </div>
                <button type="button" onclick="addUnitRow()" class="px-3 py-1.5 rounded-xl border border-amber-500/40 bg-amber-500/10 text-amber-500 text-xs font-bold hover:bg-amber-500/20">
                    + Row
                </button>
            </div>

            <form method="POST" action="{{ route('units.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label for="unit_property" class="block font-semibold mb-1.5">Property</label>
                    <select id="unit_property" name="property_id" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                        @foreach ($allProperties as $prop)
                            <option value="{{ $prop->id }}">{{ $prop->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="unit-rows-container" class="space-y-2.5">
                    <div class="grid grid-cols-12 gap-2 items-end unit-row">
                        <div class="col-span-6">
                            <label class="block font-semibold mb-1">Unit Number / Name</label>
                            <input type="text" name="units[0][unit_number]" required placeholder="e.g. A1 or Block B" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none">
                        </div>
                        <div class="col-span-6">
                            <label class="block font-semibold mb-1">Rent ({{ $symbol }})</label>
                            <input type="number" step="1" min="0" name="units[0][rent_amount]" required placeholder="300000" data-price-input class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none">
                        </div>
                    </div>
                </div>

                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 text-neutral-950 font-bold hover:bg-amber-400 transition-colors">
                    Save Units
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-4 sm:p-5 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="sm:col-span-2">
                <label for="property_search" class="block font-semibold mb-1.5">Search Property by Name</label>
                <input id="property_search" type="text" placeholder="Search property name..." oninput="filterProperties()" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
            </div>
            <div>
                <label for="property_name_filter" class="block font-semibold mb-1.5">Filter by Property</label>
                <select id="property_name_filter" onchange="filterProperties()" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:outline-none">
                    <option value="">All Properties</option>
                    @foreach ($allProperties as $prop)
                        <option value="{{ strtolower($prop->name) }}">{{ $prop->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div id="properties-list" class="space-y-4">
        @forelse ($allProperties as $property)
            @php
                $propUnits = $property->units ?? collect();
            @endphp
            <div class="property-card bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 sm:p-6 space-y-4 shadow-sm" data-property-name="{{ strtolower($property->name) }}">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-200 dark:border-neutral-800 pb-3">
                    <div>
                        <h3 class="text-lg font-bold">{{ $property->name }}</h3>
                        <p class="text-xs text-slate-500 dark:text-neutral-400">
                            {{ $property->address ?? $property->location ?? 'Address not set' }}
                            @if (!empty($property->location) && !empty($property->address) && $property->location !== $property->address)
                                · {{ $property->location }}
                            @endif
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-neutral-800 w-fit">
                        {{ $propUnits->count() }} {{ \Illuminate\Support\Str::plural('unit', $propUnits->count()) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                    @forelse ($propUnits as $unit)
                        @php
                            $assignmentsCount = \App\Models\TenantAssignment::where('unit_id', $unit->id)->count();
                            $activeAssignmentsCount = \App\Models\TenantAssignment::where('unit_id', $unit->id)
                                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
                                ->count();
                        @endphp
                        <div class="p-4 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-slate-50 dark:bg-neutral-950 space-y-2 hover:border-amber-500/60 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm">{{ $unit->unit_number }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ ($unit->status === 'occupied' || $activeAssignmentsCount > 0) ? 'bg-emerald-500/15 text-emerald-500' : 'bg-amber-500/15 text-amber-500' }}">
                                    {{ ($unit->status === 'occupied' || $activeAssignmentsCount > 0) ? 'Active' : ucfirst($unit->status ?? 'vacant') }}
                                </span>
                            </div>

                            <div class="text-sm font-bold text-amber-500">
                                {{ $symbol }} {{ number_format((float) ($unit->rent_amount ?? 0)) }} <span class="text-[11px] font-normal text-slate-500 dark:text-neutral-400">/ mo</span>
                            </div>

                            <div class="pt-1 border-t border-slate-200 dark:border-neutral-800 flex items-center justify-between text-slate-600 dark:text-neutral-300">
                                <span>Tenants assigned: <strong class="text-slate-900 dark:text-white">{{ number_format($assignmentsCount) }}</strong></span>
                                <a href="{{ route('tenants.index') }}" class="font-semibold text-amber-500 hover:underline">Manage &rarr;</a>
                            </div>
                        </div>
                    @empty
                        <div class="text-slate-500 dark:text-neutral-400 py-3">No units added under this property yet.</div>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-8 text-center text-sm text-slate-500 dark:text-neutral-400">
                No properties created yet. Add your first property above.
            </div>
        @endforelse

        <div id="no-matching-properties" class="hidden bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-8 text-center text-sm text-slate-500 dark:text-neutral-400">
            No matching properties found.
        </div>
    </div>
</div>

<script>
    let unitRowIndex = 1;
    const currencySymbol = @json($symbol);

    function addUnitRow() {
        const container = document.getElementById('unit-rows-container');
        if (!container) return;

        const row = document.createElement('div');
        row.className = 'grid grid-cols-12 gap-2 items-end unit-row';
        row.innerHTML = `
            <div class="col-span-5">
                <input type="text" name="units[${unitRowIndex}][unit_number]" required placeholder="Unit number" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none">
            </div>
            <div class="col-span-5">
                <input type="number" step="1" min="0" name="units[${unitRowIndex}][rent_amount]" required placeholder="Rent (${currencySymbol})" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none">
            </div>
            <div class="col-span-2">
                <button type="button" onclick="this.closest('.unit-row').remove()" class="w-full py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold hover:border-red-500 hover:text-red-500">
                    Remove
                </button>
            </div>
        `;
        container.appendChild(row);
        unitRowIndex++;
    }

    function filterProperties() {
        const searchInput = document.getElementById('property_search');
        const filterSelect = document.getElementById('property_name_filter');
        const emptyState = document.getElementById('no-matching-properties');
        const cards = document.querySelectorAll('#properties-list .property-card');

        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const selectedName = (filterSelect ? filterSelect.value : '').trim().toLowerCase();

        let visibleCount = 0;

        cards.forEach((card) => {
            const propName = (card.getAttribute('data-property-name') || '').toLowerCase();
            const matchesSearch = !query || propName.includes(query);
            const matchesFilter = !selectedName || propName === selectedName;

            if (matchesSearch && matchesFilter) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        if (emptyState) {
            if (cards.length > 0 && visibleCount === 0) {
                emptyState.classList.remove('hidden');
            } else {
                emptyState.classList.add('hidden');
            }
        }
    }
</script>
@endsection
