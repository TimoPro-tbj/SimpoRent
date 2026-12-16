@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Tenants', 'url' => route('tenants.index')],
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
@endphp

<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Tenants</h1>
            <p class="text-sm text-slate-500 dark:text-neutral-400">Assign tenants with email and phone contact details and portal login credentials.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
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

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 sm:p-6">
        <h2 class="text-base font-semibold mb-4">Assign tenant to unit</h2>
        <form method="POST" action="{{ route('tenants.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="name" class="block text-xs font-semibold mb-1.5">Full name *</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="Tenant full name" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold mb-1.5">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="tenant@example.com" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold mb-1.5">Phone number</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="+256 700 000 000" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label for="unit_id" class="block text-xs font-semibold mb-1.5">Unit *</label>
                    <select id="unit_id" name="unit_id" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" {{ old('unit_id') == $unit->id ? 'selected' : '' }}>
                                {{ $unit->property->name }} — {{ $unit->unit_number }} ({{ $symbol }} {{ number_format((float) $unit->rent_amount) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="start_date" class="block text-xs font-semibold mb-1.5">Start date *</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label for="end_date" class="block text-xs font-semibold mb-1.5">End date (optional)</label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold mb-1.5">Portal PIN / Password</label>
                    <input id="password" name="password" type="text" value="{{ old('password') }}" placeholder="Default: Tenant123" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                </div>

                <div class="sm:col-span-2 flex items-end justify-end">
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold hover:bg-amber-400">
                        Assign tenant
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-neutral-800 text-xs text-slate-500 dark:text-neutral-400">
                        <th class="py-3 px-4">Tenant</th>
                        <th class="py-3 px-4">Email &amp; Phone</th>
                        <th class="py-3 px-4">Unit</th>
                        <th class="py-3 px-4 text-right">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        @php
                            $tenantPerson = $assignment->user ?? $assignment->tenant;
                        @endphp
                        <tr onclick="window.location='{{ route('tenants.show', $assignment) }}'" class="border-b border-slate-100 dark:border-neutral-800/70 cursor-pointer hover:bg-slate-50 dark:hover:bg-neutral-800/50">
                            <td class="py-3 px-4 font-semibold">{{ $tenantPerson?->name ?? 'Tenant' }}</td>
                            <td class="py-3 px-4 text-xs space-y-0.5">
                                <div>{{ $tenantPerson?->email ?? '—' }}</div>
                                <div class="text-slate-500 dark:text-neutral-400">{{ $tenantPerson?->phone ?? '—' }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs">{{ $assignment->unit?->property?->name }} — {{ $assignment->unit?->unit_number }}</td>
                            <td class="py-3 px-4 text-right font-semibold">{{ $symbol }} {{ number_format((float) $assignment->balance) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 px-4 text-center text-sm text-slate-500 dark:text-neutral-400">No tenants assigned yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
