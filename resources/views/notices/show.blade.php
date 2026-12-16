@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Notices', 'url' => route('notices.index')],
        ['label' => $notice->reference, 'url' => route('notices.show', $notice)],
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
    $assignment = $notice->assignment;
    $monthlyRent = $assignment->unit->rent_amount ?? 0;
    $dailyRent = (int) round($monthlyRent / 30);
    $deadlineDate = $notice->notice_date->copy()->addDays(30);
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300 print:hidden">
            {{ session('status') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 print:hidden">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">{{ $notice->reference }}</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">
                @if($notice->status === 'issued' && $notice->issued_at)
                    Issued {{ $notice->issued_at->format('d M Y') }}. {{ $assignment->tenant->name }}
                @else
                    Draft status
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if($notice->status !== 'issued')
                <form method="POST" action="{{ route('notices.issue', $notice) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold">Issue Notice</button>
                </form>
            @endif
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold">Print</button>
        </div>
    </div>

    <div class="bg-white text-neutral-900 rounded-xl p-6 sm:p-10 space-y-6 shadow">
        <div class="flex items-start justify-between border-b border-neutral-300 pb-4">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-lg border border-neutral-900 font-bold flex items-center justify-center text-sm">
                    {{ strtoupper(substr($notice->author->name ?? 'S', 0, 1)) }}
                </div>
                <div class="font-bold text-lg">{{ $notice->author->name ?? 'SimpoRent' }}</div>
            </div>
            <div class="text-right">
                <div class="font-bold text-base">Notice</div>
                <div class="text-xs text-neutral-600">{{ $notice->reference }}</div>
            </div>
        </div>

        <div class="text-right text-xs text-neutral-700">
            {{ $notice->notice_date->format('d M Y') }}
        </div>

        <div class="text-xs space-y-0.5 text-neutral-800">
            <div class="font-semibold">{{ $assignment->tenant->name }}</div>
            <div>{{ $assignment->unit->property->name }}</div>
            <div>{{ $assignment->unit->property->address }}</div>
        </div>

        <div class="text-xs text-neutral-800">
            Dear {{ $assignment->tenant->name }},
        </div>

        <div class="text-xs font-bold uppercase underline text-neutral-900">
            RE: {{ strtoupper($notice->notice_type) }}
        </div>

        <p class="text-xs leading-relaxed text-neutral-800">
            You are in arrears of rent. As at the date of this notice you owe {{ $symbol }} {{ number_format($assignment->balance) }}.
            @if($notice->rent_unpaid_since)
                The rent has been unpaid since {{ $notice->rent_unpaid_since->format('d M Y') }}.
            @endif
            Your rent is {{ $symbol }} {{ number_format($monthlyRent) }} per month[cite: 14].
        </p>

        <p class="text-xs leading-relaxed text-neutral-800">
            TAKE NOTICE that we are terminating your tenancy for non-payment of rent. On or before {{ $deadlineDate->format('d M Y') }}, being thirty (30) days from the date of this notice, you are required to pay the full arrears and to give up vacant possession of the property. That is, you must move out and leave it empty of all persons and belongings[cite: 14].
        </p>

        <p class="text-xs leading-relaxed text-neutral-800">
            Rent continues to accrue from day to day.
            @if($notice->daily_accrues_from)
                With effect from {{ $notice->daily_accrues_from->format('d M Y') }}
            @else
                With effect from {{ $notice->notice_date->format('d M Y') }}
            @endif
            it accrues at {{ $symbol }} {{ number_format($dailyRent) }} per day for every day you remain in the property. This figure is your monthly rent of {{ $symbol }} {{ number_format($monthlyRent) }} divided by 30 days. It is payable in addition to the arrears stated above[cite: 14].
        </p>
    </div>
</div>
@endsection