@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Notices', 'url' => route('notices.index')],
    ]
])

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Notices</h1>
            <p class="text-sm text-slate-500 dark:text-neutral-400">Demands for arrears and notices to vacate. A draft can change; an issued notice stays as it was sent.</p>
        </div>
        <a href="{{ route('notices.create') }}" class="px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold self-start">
            + Write notice
        </a>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-neutral-800 text-xs text-slate-500 dark:text-neutral-400">
                        <th class="py-3 px-4">Reference</th>
                        <th class="py-3 px-4">Tenant</th>
                        <th class="py-3 px-4 text-right">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notices as $notice)
                        <tr onclick="window.location='{{ route('notices.show', $notice) }}'" class="border-b border-slate-100 dark:border-neutral-800/70 cursor-pointer hover:bg-slate-50 dark:hover:bg-neutral-800/50 transition-colors">
                            <td class="py-3.5 px-4 font-semibold">{{ $notice->reference }}</td>
                            <td class="py-3.5 px-4">{{ $notice->assignment?->tenant?->name ?? 'Tenant' }}</td>
                            <td class="py-3.5 px-4 text-right text-xs text-slate-500 dark:text-neutral-400">
                                @if($notice->status === 'issued' && $notice->issued_at)
                                    Issued {{ $notice->issued_at->format('d M Y') }}
                                @else
                                    Draft
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 px-4 text-center text-sm text-slate-500 dark:text-neutral-400">No notices written yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection