@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Utilities', 'url' => route('utilities.index')],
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
@endphp

<div class="max-w-6xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Utility Bills</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">Add water, power, garbage, or service bills per unit and track payment status.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-2.5 text-xs sm:text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl bg-red-500/10 border border-red-500/30 p-3 text-xs text-red-700 dark:text-red-300">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3 h-fit">
            <h2 class="text-base font-bold">Add Utility Bill</h2>
            <form method="POST" action="{{ route('utilities.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold mb-1">Unit</label>
                    <select name="unit_id" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
                        @foreach ($units ?? [] as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->property?->name }} — {{ $unit->unit_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Utility Type</label>
                    <input type="text" name="type" required placeholder="e.g. Water, Electricity, Garbage" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold mb-1">Amount ({{ $symbol }})</label>
                        <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0" data-price-input class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Billing Month</label>
                        <input type="text" name="billing_month" value="{{ now()->format('Y-m') }}" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 text-neutral-950 font-bold hover:bg-amber-400">
                    Save Utility Bill
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold">Recorded Utility Bills</h2>
                <span class="text-xs text-slate-400">{{ ($bills ?? collect())->count() }} bills</span>
            </div>

            <div class="space-y-2.5">
                @forelse ($bills ?? [] as $bill)
                    <div class="p-3.5 rounded-xl border border-slate-200 dark:border-neutral-800 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-bold text-sm">{{ $bill->type }} — {{ $symbol }} {{ number_format((float) $bill->amount) }}</div>
                            <div class="text-slate-500 dark:text-neutral-400">
                                {{ $bill->unit?->property?->name }} — {{ $bill->unit?->unit_number }} · {{ $bill->billing_month ?? $bill->created_at?->format('Y-m') }}
                            </div>
                        </div>

                        <form method="POST" action="{{ route('utilities.toggle', $bill) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3 py-1.5 rounded-lg font-semibold {{ $bill->is_paid ? 'bg-emerald-500/15 text-emerald-500 hover:bg-emerald-500/25' : 'bg-amber-500/15 text-amber-500 hover:bg-amber-500/25' }}">
                                {{ $bill->is_paid ? 'Paid' : 'Unpaid' }}
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="text-xs text-slate-500 dark:text-neutral-400 py-8 text-center">No utility bills recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection