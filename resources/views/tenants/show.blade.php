@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Tenants', 'url' => route('tenants.index')],
        ['label' => $assignment->unit->property->name, 'url' => route('properties.index')],
        ['label' => $assignment->tenant->name, 'url' => route('tenants.show', $assignment)],
    ]
])

@section('content')
@php
    $currency = \App\Models\Setting::where('key', 'currency')->value('value') ?? 'UGX';
    $symbol = match($currency) {
        'GHS' => 'GH₵',
        'USD' => '$',
        'KES' => 'KSh',
        'EUR' => '€',
        default => 'UGX',
    };

    $start = \Carbon\Carbon::parse($assignment->start_date)->startOfDay();
    $end = $assignment->end_date ? \Carbon\Carbon::parse($assignment->end_date)->startOfDay() : $start->copy()->addDays(47);
    $daysDiff = now()->startOfDay()->diffInDays($end, false);
    $lastPayment = $assignment->unit->payments->sortByDesc('created_at')->first();

    $ledgerRows = collect();

    $ledgerRows->push([
        'item' => 'Rent for ' . $start->format('M Y'),
        'sub' => 'Unit ' . $assignment->unit->unit_number,
        'date' => $start->format('d M Y'),
        'charged' => $assignment->unit->rent_amount,
        'paid' => null,
        'balance_after' => $assignment->unit->rent_amount,
        'sort_ts' => $start->timestamp,
    ]);

    foreach ($assignment->unit->utilityBills as $bill) {
        $ledgerRows->push([
            'item' => ucfirst($bill->utility_type) . ' (' . $bill->billing_month . ')',
            'sub' => 'Utility bill',
            'date' => $bill->created_at ? $bill->created_at->format('d M Y') : $start->format('d M Y'),
            'charged' => $bill->amount,
            'paid' => null,
            'balance_after' => null,
            'sort_ts' => $bill->created_at ? $bill->created_at->timestamp : $start->timestamp + 1,
        ]);
    }

    foreach ($assignment->unit->payments as $payment) {
        $ledgerRows->push([
            'item' => 'Payment (' . $payment->reference . ')',
            'sub' => strtoupper(str_replace('_', ' ', $payment->method)),
            'date' => $payment->created_at ? $payment->created_at->format('d M Y') : now()->format('d M Y'),
            'charged' => null,
            'paid' => $payment->status === 'simulated_paid' ? $payment->amount : null,
            'balance_after' => null,
            'sort_ts' => $payment->created_at ? $payment->created_at->timestamp : now()->timestamp,
        ]);
    }

    $running = 0;
    $sortedAsc = $ledgerRows->sortBy('sort_ts')->values()->map(function ($row) use (&$running) {
        if ($row['charged'] !== null) {
            $running += $row['charged'];
        }
        if ($row['paid'] !== null) {
            $running = max(0, $running - $row['paid']);
        }
        $row['balance_after'] = $running;
        return $row;
    });

    $finalLedger = $sortedAsc->reverse()->values();
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl bg-red-500/10 border border-red-500/30 p-3 text-sm text-red-700 dark:text-red-300">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4 min-w-0">
            <div class="h-12 w-12 shrink-0 rounded-full bg-sky-500/20 text-sky-400 font-bold flex items-center justify-center text-lg">
                {{ strtoupper(substr($assignment->tenant->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight truncate">{{ $assignment->tenant->name }}</h1>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-neutral-400 mt-1">
                    <span>{{ $assignment->unit->property->name }} ({{ $assignment->unit->unit_number }})</span>
                    <span>{{ $assignment->tenant->phone }}</span>
                    <span>{{ $assignment->tenant->email }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-1">
        <div class="text-2xl sm:text-3xl font-bold {{ $assignment->balance > 0 ? 'text-rose-500' : 'text-emerald-500' }}">
            {{ $symbol }} {{ number_format($assignment->balance) }}
            <span class="text-sm font-normal text-slate-500 dark:text-neutral-400">{{ $assignment->balance > 0 ? 'owed' : 'settled' }}</span>
        </div>
        <div class="text-xs text-slate-500 dark:text-neutral-400">
            Started {{ $start->format('d M Y') }}.
            @if($lastPayment)
                Last payment {{ $lastPayment->created_at->format('d M Y') }}, {{ $symbol }} {{ number_format($lastPayment->amount) }}.
            @endif
        </div>
    </div>

    <div class="grid grid-cols-12 gap-1 pt-2 text-[11px] text-slate-500 dark:text-neutral-500">
        @foreach(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'] as $idx => $m)
            <div class="text-center pb-1 border-b-2 {{ ($idx + 1) === (int) now()->format('n') ? 'border-slate-300 dark:border-neutral-300 text-slate-900 dark:text-white font-semibold' : 'border-slate-200 dark:border-neutral-800' }}">
                {{ $m }}
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-neutral-400">
        <span class="font-semibold text-slate-900 dark:text-neutral-100">{{ $symbol }} {{ number_format($assignment->unit->rent_amount) }} a month</span>
        <span>—</span>
        <span>{{ $start->format('d M Y') }} to {{ $end->format('d M Y') }}</span>
        @if($daysDiff >= 0)
            <span>, {{ $daysDiff }} days left</span>
        @endif
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
        <div class="flex flex-wrap items-center gap-1 bg-white dark:bg-neutral-900 border border-slate-200 dark:border-neutral-800 p-1 rounded-xl text-xs">
            <button type="button" onclick="switchTenantTab('transactions')" data-tab-btn="transactions" class="px-3 py-1.5 rounded-lg font-semibold bg-slate-900 text-white dark:bg-neutral-800">Transactions</button>
            <button type="button" onclick="switchTenantTab('rent')" data-tab-btn="rent" class="px-3 py-1.5 rounded-lg text-slate-500 dark:text-neutral-400">Rent & fees</button>
            <button type="button" onclick="switchTenantTab('notices')" data-tab-btn="notices" class="px-3 py-1.5 rounded-lg text-slate-500 dark:text-neutral-400">Notices</button>
            <button type="button" onclick="switchTenantTab('settings')" data-tab-btn="settings" class="px-3 py-1.5 rounded-lg text-slate-500 dark:text-neutral-400">Settings</button>
        </div>

        <button type="button" onclick="document.getElementById('record-payment-panel').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold self-start sm:self-auto">
            Record payment
        </button>
    </div>

    <form id="record-payment-panel" method="POST" action="{{ route('tenants.pay', $assignment) }}" class="hidden bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-4">
        @csrf
        <div class="text-sm font-semibold">Record Simulated Payment</div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs text-slate-500 dark:text-neutral-400 mb-1">Amount</label>
                <div class="flex items-center rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3">
                    <span data-currency-badge class="text-xs font-bold text-amber-500 mr-2 opacity-100">{{ $symbol }}</span>
                    <input data-price-input name="amount" type="number" min="1" value="{{ max(1, $assignment->balance) }}" required class="w-full bg-transparent py-2 text-sm focus:outline-none">
                </div>
                <div data-price-preview class="text-[11px] font-semibold text-amber-500 mt-1 h-4"></div>
            </div>
            <div>
                <label class="block text-xs text-slate-500 dark:text-neutral-400 mb-1">Method</label>
                <select name="method" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
                    <option value="mtn_momo">Mobile money (MTN)</option>
                    <option value="airtel_money">Mobile money (Airtel)</option>
                    <option value="card">Card</option>
                    <option value="cash">Cash</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold">Save Payment</button>
            </div>
        </div>
    </form>

    <div id="tab-transactions" data-tab-panel class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-neutral-800 text-xs text-slate-500 dark:text-neutral-400">
                        <th class="py-3 px-4">Item</th>
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4 text-right">Charged</th>
                        <th class="py-3 px-4 text-right">Paid</th>
                        <th class="py-3 px-4 text-right">Balance after</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($finalLedger as $row)
                        <tr class="border-b border-slate-100 dark:border-neutral-800/70">
                            <td class="py-3.5 px-4">
                                <div class="font-semibold">{{ $row['item'] }}</div>
                                <div class="text-xs text-slate-500 dark:text-neutral-400">{{ $row['sub'] }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-slate-500 dark:text-neutral-400">{{ $row['date'] }}</td>
                            <td class="py-3.5 px-4 text-right text-xs">
                                @if($row['charged'] !== null)
                                    {{ $symbol }} {{ number_format($row['charged']) }}
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right text-xs font-semibold text-emerald-500">
                                @if($row['paid'] !== null)
                                    {{ $symbol }} {{ number_format($row['paid']) }}
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right text-xs font-semibold">
                                {{ $symbol }} {{ number_format($row['balance_after']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div id="tab-rent" data-tab-panel class="hidden bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 space-y-3 text-sm">
        <div class="font-semibold">Monthly Rent & Utility Bills</div>
        <div class="text-xs text-slate-500 dark:text-neutral-400">Unit {{ $assignment->unit->unit_number }} monthly rent: {{ $symbol }} {{ number_format($assignment->unit->rent_amount) }}</div>
        @forelse($assignment->unit->utilityBills as $bill)
            <div class="flex justify-between py-2 border-t border-slate-100 dark:border-neutral-800 text-xs">
                <span class="capitalize font-medium">{{ $bill->utility_type }} ({{ $bill->billing_month }})</span>
                <span>{{ $symbol }} {{ number_format($bill->amount) }}</span>
            </div>
        @empty
            <div class="text-xs text-slate-500 dark:text-neutral-400">No extra utility bills logged.</div>
        @endforelse
    </div>

    <div id="tab-notices" data-tab-panel class="hidden bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 space-y-3 text-sm">
        <div class="font-semibold">Welcome SMS & Notices</div>
        @forelse($smsLogs as $log)
            <div class="p-3 rounded-xl border border-slate-200 dark:border-neutral-800 text-xs space-y-1">
                <div class="font-semibold">PIN: {{ $log->login_pin ?? 'N/A' }} · {{ $log->recipient_phone }}</div>
                <div class="text-slate-500 dark:text-neutral-400">{{ $log->message }}</div>
            </div>
        @empty
            <div class="text-xs text-slate-500 dark:text-neutral-400">No SMS notices logged.</div>
        @endforelse
    </div>

    <div id="tab-settings" data-tab-panel class="hidden bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 space-y-4">
        <form method="POST" action="{{ route('tenants.update', $assignment) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs text-slate-500 dark:text-neutral-400 mb-1">Tenant Name</label>
                <input name="name" type="text" value="{{ $assignment->tenant->name }}" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-500 dark:text-neutral-400 mb-1">Phone</label>
                <input name="phone" type="text" value="{{ $assignment->tenant->phone }}" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-500 dark:text-neutral-400 mb-1">Balance</label>
                <input name="balance" type="number" min="0" value="{{ $assignment->balance }}" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-sm">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold">Update</button>
            </div>
        </form>

        <form method="POST" action="{{ route('tenants.destroy', $assignment) }}" class="pt-3 border-t border-slate-200 dark:border-neutral-800">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-semibold">Delete Tenant</button>
        </form>
    </div>
</div>

<script>
    function switchTenantTab(tabName) {
        document.querySelectorAll('[data-tab-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.id !== 'tab-' + tabName);
        });

        document.querySelectorAll('[data-tab-btn]').forEach((btn) => {
            const active = btn.getAttribute('data-tab-btn') === tabName;
            btn.classList.toggle('font-semibold', active);
            btn.classList.toggle('bg-slate-900', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('dark:bg-neutral-800', active);
            btn.classList.toggle('text-slate-500', !active);
            btn.classList.toggle('dark:text-neutral-400', !active);
        });
    }
</script>
@endsection