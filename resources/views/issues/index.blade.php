@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Issues & Complaints', 'url' => route('issues.index')],
    ]
])

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Tenant Issues &amp; Complaints</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">Review maintenance requests, update progress, and reply directly to tenants.</p>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <a href="{{ route('issues.index', ['status' => 'all']) }}" class="px-3 py-1.5 rounded-xl font-semibold {{ $statusFilter === 'all' ? 'bg-amber-500 text-neutral-950' : 'border border-slate-300 dark:border-neutral-700' }}">
                All ({{ $openCount + $inProgressCount + $resolvedCount }})
            </a>
            <a href="{{ route('issues.index', ['status' => 'open']) }}" class="px-3 py-1.5 rounded-xl font-semibold {{ $statusFilter === 'open' ? 'bg-red-500 text-white' : 'border border-slate-300 dark:border-neutral-700' }}">
                Open ({{ $openCount }})
            </a>
            <a href="{{ route('issues.index', ['status' => 'in_progress']) }}" class="px-3 py-1.5 rounded-xl font-semibold {{ $statusFilter === 'in_progress' ? 'bg-amber-500 text-neutral-950' : 'border border-slate-300 dark:border-neutral-700' }}">
                In Progress ({{ $inProgressCount }})
            </a>
            <a href="{{ route('issues.index', ['status' => 'resolved']) }}" class="px-3 py-1.5 rounded-xl font-semibold {{ $statusFilter === 'resolved' ? 'bg-emerald-500 text-neutral-950' : 'border border-slate-300 dark:border-neutral-700' }}">
                Resolved ({{ $resolvedCount }})
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-2.5 text-xs sm:text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    <div class="space-y-3">
        @forelse ($issues as $issue)
            @php
                $badgeClasses = match($issue->status) {
                    'resolved' => 'bg-emerald-500/15 text-emerald-500',
                    'in_progress' => 'bg-amber-500/15 text-amber-500',
                    default => 'bg-red-500/15 text-red-500',
                };
            @endphp
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-4 sm:p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold">{{ $issue->subject }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase {{ $badgeClasses }}">
                                {{ str_replace('_', ' ', $issue->status) }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">
                            {{ $issue->tenant?->name ?? 'Tenant' }}
                            @if ($issue->unit)
                                · {{ $issue->unit->property?->name }} — Unit {{ $issue->unit->unit_number }}
                            @endif
                            · {{ $issue->created_at?->diffForHumans() }}
                        </div>
                    </div>
                </div>

                <p class="text-sm text-slate-700 dark:text-neutral-300 bg-slate-50 dark:bg-neutral-950 border border-slate-200 dark:border-neutral-800 rounded-xl p-3">
                    {{ $issue->description }}
                </p>

                <form method="POST" action="{{ route('tenant.issues.status', $issue) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 items-end">
                    @csrf
                    @method('PATCH')
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Response to tenant</label>
                        <input type="text" name="landlord_reply" value="{{ $issue->landlord_reply }}" placeholder="Write a response or technician update..." class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Status</label>
                        <select name="status" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3 py-2 text-xs">
                            <option value="open" {{ $issue->status === 'open' ? 'selected' : '' }}>Open</option>
                            <option value="in_progress" {{ $issue->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="resolved" {{ $issue->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="w-full py-2 px-3 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold hover:bg-amber-400">
                            Save &amp; Reply
                        </button>
                    </div>
                </form>
            </div>
        @empty
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-8 text-center text-sm text-slate-500 dark:text-neutral-400">
                No tenant issues found for this filter.
            </div>
        @endforelse
    </div>
</div>
@endsection