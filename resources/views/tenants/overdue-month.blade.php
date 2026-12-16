@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => '1+ Month Unpaid', 'url' => route('tenants.overdue-month')],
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
            <h1 class="text-2xl font-bold tracking-tight">Tenants With 1+ Month &amp; Unpaid Balance</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">Active tenants who have completed at least one month and still have an outstanding balance.</p>
        </div>

        <a href="{{ route('dashboard') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold hover:border-amber-500 transition-colors w-fit">
            Back to Dashboard
        </a>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-2.5 text-xs sm:text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-neutral-800 text-xs text-slate-500 dark:text-neutral-400">
                        <th class="py-3 px-4">Tenant</th>
                        <th class="py-3 px-4">Contacts</th>
                        <th class="py-3 px-4">Room / Unit</th>
                        <th class="py-3 px-4">Started</th>
                        <th class="py-3 px-4 text-right">Balance Owed</th>
                        <th class="py-3 px-4 text-right">Notice</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        @php
                            $tenantPerson = $assignment->user ?? $assignment->tenant;
                        @endphp
                        <tr class="border-b border-slate-100 dark:border-neutral-800/70 align-top">
                            <td class="py-3 px-4 font-semibold">
                                <a href="{{ route('tenants.show', $assignment) }}" class="hover:text-amber-500 hover:underline">
                                    {{ $tenantPerson?->name ?? 'Tenant' }}
                                </a>
                            </td>
                            <td class="py-3 px-4 text-xs space-y-0.5">
                                <div>{{ $tenantPerson?->email ?? '—' }}</div>
                                <div class="text-slate-500 dark:text-neutral-400">{{ $tenantPerson?->phone ?? '—' }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs">
                                <div class="font-semibold">{{ $assignment->unit?->property?->name ?? 'Property' }}</div>
                                <div class="text-slate-500 dark:text-neutral-400">Unit {{ $assignment->unit?->unit_number ?? '—' }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs">
                                {{ $assignment->start_date ? \Carbon\Carbon::parse($assignment->start_date)->format('d M Y') : '—' }}
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-amber-500">
                                {{ $symbol }} {{ number_format((float) $assignment->balance) }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <form method="POST" action="{{ route('tenants.issue-notice', $assignment) }}" class="inline-flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-1.5">
                                    @csrf
                                    <input type="text" name="message" placeholder="Payment reminder / notice" class="rounded-lg border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-2.5 py-1.5 text-xs w-44">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 text-neutral-950 text-xs font-semibold hover:bg-amber-400 whitespace-nowrap">
                                        Issue Notice
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 px-4 text-center text-sm text-slate-500 dark:text-neutral-400">
                                No tenants have completed a month with an unpaid balance.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
