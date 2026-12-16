@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Payments', 'url' => route('payments.index')],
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
            <h1 class="text-2xl font-bold tracking-tight">Payments &amp; Receipts</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">Record rent and utility payments, print receipts, and manage payment history.</p>
        </div>

        <form method="POST" action="{{ route('billing.run-monthly') }}">
            @csrf
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold hover:bg-amber-400 transition-colors">
                Run Monthly Billing ({{ now()->format('M Y') }})
            </button>
        </form>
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
            <h2 class="text-base font-bold">Record Payment</h2>
            <form method="POST" action="{{ route('payments.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold mb-1">Unit</label>
                    <select name="unit_id" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
                        @foreach ($units ?? [] as $unit)
                            <option value="{{ $unit->id }}">
                                {{ $unit->property?->name }} — {{ $unit->unit_number }}
                                @if ($unit->currentAssignment?->user)
                                    ({{ $unit->currentAssignment->user->name }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Amount ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="1" name="amount" required placeholder="0" data-price-input class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Payment Method</label>
                    <select name="method" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
                        <option value="MTN Mobile Money">MTN Mobile Money</option>
                        <option value="Airtel Money">Airtel Money</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 text-neutral-950 font-bold hover:bg-amber-400">
                    Save Payment
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold">Payment History</h2>
                <span class="text-xs text-slate-400">{{ ($payments ?? collect())->count() }} payments</span>
            </div>

            <div class="space-y-2.5">
                @forelse ($payments ?? [] as $payment)
                    <div class="p-3.5 rounded-xl border border-slate-200 dark:border-neutral-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                        <div>
                            <div class="font-bold text-sm">{{ $symbol }} {{ number_format((float) $payment->amount) }}</div>
                            <div class="text-slate-500 dark:text-neutral-400">
                                {{ $payment->unit?->property?->name }} — {{ $payment->unit?->unit_number }}
                                · {{ $payment->method ?? 'Payment' }}
                                · {{ $payment->created_at?->format('d M Y H:i') }}
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('payments.receipt', $payment) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-neutral-700 font-semibold hover:border-amber-500 hover:text-amber-500">
                                Receipt
                            </a>
                            <form method="POST" action="{{ route('payments.destroy', $payment) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white dark:bg-neutral-800 font-semibold hover:bg-red-600 transition-colors">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-500 dark:text-neutral-400 py-8 text-center">No payments recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection