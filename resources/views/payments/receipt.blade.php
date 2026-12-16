@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Payments', 'url' => route('payments.index')],
        ['label' => 'Receipt #' . $payment->id, 'url' => route('payments.receipt', $payment)],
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
    $tenantName = $payment->unit?->currentAssignment?->user?->name ?? 'Tenant';
    $tenantEmail = $payment->unit?->currentAssignment?->user?->email ?? '';
    $propertyName = $payment->unit?->property?->name ?? 'Property';
    $unitNumber = $payment->unit?->unit_number ?? 'Unit';
    $remainingBalance = (float) ($payment->unit?->currentAssignment?->balance ?? 0);
@endphp

<div class="max-w-2xl mx-auto space-y-4">
    <div class="flex items-center justify-between gap-2 print:hidden">
        <a href="{{ url()->previous() }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold hover:border-amber-500">
            Back
        </a>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-bold hover:bg-amber-400">
            Print Receipt
        </button>
    </div>

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-slate-200 dark:border-neutral-800 pb-5">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-amber-500">SimpoRent Official Receipt</div>
                <h1 class="text-2xl font-bold mt-1">Payment Receipt #{{ $payment->id }}</h1>
                <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">Issued {{ $payment->created_at?->format('d M Y, H:i') ?? now()->format('d M Y, H:i') }}</p>
            </div>
            <div class="sm:text-right">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-500 uppercase">
                    {{ str_replace('_', ' ', $payment->status ?? 'paid') }}
                </span>
                <div class="text-2xl font-extrabold text-amber-500 mt-2">{{ $symbol }} {{ number_format((float) $payment->amount) }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-neutral-950 border border-slate-200 dark:border-neutral-800 space-y-1">
                <div class="text-[11px] font-semibold uppercase text-slate-400">Received From</div>
                <div class="text-sm font-bold">{{ $tenantName }}</div>
                @if ($tenantEmail !== '')
                    <div class="text-slate-500 dark:text-neutral-400">{{ $tenantEmail }}</div>
                @endif
            </div>

            <div class="p-4 rounded-xl bg-slate-50 dark:bg-neutral-950 border border-slate-200 dark:border-neutral-800 space-y-1">
                <div class="text-[11px] font-semibold uppercase text-slate-400">Property &amp; Unit</div>
                <div class="text-sm font-bold">{{ $propertyName }} — {{ $unitNumber }}</div>
                <div class="text-slate-500 dark:text-neutral-400">Method: {{ $payment->method ?? 'Payment' }}</div>
            </div>
        </div>

        <div class="border border-slate-200 dark:border-neutral-800 rounded-xl overflow-hidden text-xs">
            <div class="bg-slate-50 dark:bg-neutral-950 px-4 py-2.5 font-semibold flex justify-between">
                <span>Description</span>
                <span>Amount</span>
            </div>
            <div class="px-4 py-3 flex justify-between border-t border-slate-200 dark:border-neutral-800">
                <span>Rent / Utility Settlement ({{ $propertyName }} — {{ $unitNumber }})</span>
                <span class="font-bold">{{ $symbol }} {{ number_format((float) $payment->amount) }}</span>
            </div>
            <div class="px-4 py-3 flex justify-between border-t border-slate-200 dark:border-neutral-800 bg-slate-50/60 dark:bg-neutral-950/50">
                <span class="text-slate-500 dark:text-neutral-400">Current Remaining Balance</span>
                <span class="font-bold text-amber-500">{{ $symbol }} {{ number_format($remainingBalance) }}</span>
            </div>
        </div>

        <div class="text-center text-xs text-slate-500 dark:text-neutral-400 pt-2">
            Thank you for using SimpoRent. Keep this receipt for your tenancy records.
        </div>
    </div>
</div>
@endsection