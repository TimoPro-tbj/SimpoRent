@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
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
    $monthElapsedUnpaidCount = ($monthElapsedUnpaidAssignments ?? collect())->count();
    $monthElapsedUnpaidTotal = ($monthElapsedUnpaidAssignments ?? collect())->sum(fn ($item) => (float) ($item->balance ?? 0));
@endphp

<div class="max-w-6xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Landlord Dashboard</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">Overview of occupancy, rent balances, monthly billing, and recent activity.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('billing.run-monthly') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold hover:bg-amber-400 transition-colors">
                    Run Monthly Billing ({{ now()->format('M Y') }})
                </button>
            </form>
            <a href="{{ route('properties.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold hover:border-amber-500 transition-colors">
                Manage Properties
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-2.5 text-xs sm:text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Occupancy</div>
            <div class="text-2xl font-bold">{{ $occupiedUnits }} / {{ $totalUnits }}</div>
            <div class="text-xs text-slate-500 dark:text-neutral-400">{{ $occupancyRate }}% units occupied</div>
        </div>

        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Unpaid Balances</div>
            <div class="text-2xl font-bold text-amber-500">{{ $symbol }} {{ number_format((float) $unpaidAmount) }}</div>
            <div class="text-xs text-slate-500 dark:text-neutral-400">Across active tenant assignments</div>
        </div>

        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Collected Total</div>
            <div class="text-2xl font-bold text-emerald-500">{{ $symbol }} {{ number_format((float) $paidTotal) }}</div>
            <div class="text-xs text-slate-500 dark:text-neutral-400">{{ $paymentRate }}% collection rate</div>
        </div>

        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Expiring Leases (30d)</div>
            <div class="text-2xl font-bold">{{ ($expiringLeases ?? collect())->count() }}</div>
            <div class="text-xs text-slate-500 dark:text-neutral-400">Ending within 30 days</div>
        </div>

        <a href="{{ route('tenants.overdue-month') }}" class="block bg-white dark:bg-neutral-900 rounded-2xl border border-amber-500/40 hover:border-amber-500 p-4 space-y-1 transition-colors group">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-500">1+ Mo Unpaid</span>
                <span class="text-xs font-bold text-amber-500 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
            </div>
            <div class="text-2xl font-bold">{{ $monthElapsedUnpaidCount }}</div>
            <div class="text-xs text-slate-500 dark:text-neutral-400">{{ $symbol }} {{ number_format((float) $monthElapsedUnpaidTotal) }} due</div>
        </a>
    </div>

    @if (($expiringLeases ?? collect())->isNotEmpty())
        <div class="bg-amber-500/10 border border-amber-500/30 rounded-2xl p-4 space-y-2">
            <div class="text-xs font-bold uppercase tracking-wider text-amber-400">Leases Expiring Within 30 Days</div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                @foreach ($expiringLeases as $lease)
                    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-slate-200 dark:border-neutral-800 p-3 flex items-center justify-between gap-2 text-xs">
                        <div>
                            <div class="font-bold">{{ $lease->user?->name ?? 'Tenant' }}</div>
                            <div class="text-slate-500 dark:text-neutral-400">{{ $lease->unit?->property?->name }} — {{ $lease->unit?->unit_number }} · Ends {{ \Carbon\Carbon::parse($lease->end_date)->format('d M Y') }}</div>
                        </div>
                        <form method="POST" action="{{ route('tenants.checkout', $lease) }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white dark:bg-neutral-800 font-semibold hover:bg-red-600 transition-colors">
                                End Lease
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold">Recent Payments</h2>
                <a href="{{ route('payments.index') }}" class="text-xs font-semibold text-amber-500 hover:underline">View all</a>
            </div>
            <div class="space-y-2">
                @forelse ($recentPayments as $payment)
                    <div class="p-3 rounded-xl border border-slate-200 dark:border-neutral-800 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold">{{ $symbol }} {{ number_format((float) $payment->amount) }}</div>
                            <div class="text-slate-500 dark:text-neutral-400">{{ $payment->unit?->property?->name }} — {{ $payment->unit?->unit_number }} · {{ $payment->method ?? 'Payment' }}</div>
                        </div>
                        <a href="{{ route('payments.receipt', $payment) }}" target="_blank" class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-neutral-700 font-semibold hover:border-amber-500 hover:text-amber-500">
                            Receipt
                        </a>
                    </div>
                @empty
                    <div class="text-xs text-slate-500 dark:text-neutral-400 py-6 text-center">No recent payments.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold">Recent Audit Logs</h2>
                <a href="{{ route('audit-logs.index') }}" class="text-xs font-semibold text-amber-500 hover:underline">View all</a>
            </div>
            <div class="space-y-2">
                @forelse ($recentLogs as $log)
                    <div class="p-3 rounded-xl border border-slate-200 dark:border-neutral-800 text-xs space-y-0.5">
                        <div class="font-bold">{{ $log->action ?? 'Activity' }}</div>
                        <div class="text-slate-500 dark:text-neutral-400">{{ $log->details ?? '' }} · {{ $log->created_at?->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="text-xs text-slate-500 dark:text-neutral-400 py-6 text-center">No audit logs recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
