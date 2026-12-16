@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Audit log', 'url' => route('audit-logs.index')],
    ]
])

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <div>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Audit log</h1>
        <p class="text-sm text-slate-500 dark:text-neutral-400">Every record made, corrected, reversed or deleted, by whom, and what it was before[cite: 20, 21].</p>
    </div>

    <form method="GET" action="{{ route('audit-logs.index') }}" class="flex items-center gap-2 max-w-md">
        <input name="q" type="text" value="{{ $search }}" placeholder="Search action, item, or user" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 px-3.5 py-2 text-sm">
        <button type="submit" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold">Search</button>
    </form>

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-neutral-800 text-xs text-slate-500 dark:text-neutral-400">
                        <th class="py-3 px-4">What</th>
                        <th class="py-3 px-4">Who</th>
                        <th class="py-3 px-4 text-right">When</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr class="border-b border-slate-100 dark:border-neutral-800/70">
                            <td class="py-3.5 px-4">
                                <div class="font-semibold">{{ $log->what }}</div>
                                @if($log->detail)
                                    <div class="text-xs text-slate-500 dark:text-neutral-400">{{ $log->detail }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs sm:text-sm">{{ $log->who }}</td>
                            <td class="py-3.5 px-4 text-right text-xs text-slate-500 dark:text-neutral-400 whitespace-nowrap">
                                {{ $log->created_at?->format('d M Y, H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 px-4 text-center text-sm text-slate-500 dark:text-neutral-400">No audit entries recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection