@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Currencies & Theme', 'url' => route('settings.edit')],
    ]
])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Currencies, Theme & Colors</h1>
        <p class="text-sm text-slate-500 dark:text-neutral-400">Select your active currency symbol and customize workspace colors.</p>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('settings.update') }}" class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="currency" class="block text-xs font-medium text-slate-600 dark:text-neutral-300 mb-1.5">Active Currency</label>
            <select id="currency" name="currency" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                <option value="UGX" {{ ($settings['currency'] ?? 'UGX') === 'UGX' ? 'selected' : '' }}>UGX — Ugandan Shilling</option>
                <option value="GHS" {{ ($settings['currency'] ?? 'UGX') === 'GHS' ? 'selected' : '' }}>GHS (GH₵) — Ghana Cedi / Shilling</option>
                <option value="USD" {{ ($settings['currency'] ?? 'UGX') === 'USD' ? 'selected' : '' }}>USD ($) — US Dollar</option>
                <option value="KES" {{ ($settings['currency'] ?? 'UGX') === 'KES' ? 'selected' : '' }}>KES (KSh) — Kenyan Shilling</option>
                <option value="EUR" {{ ($settings['currency'] ?? 'UGX') === 'EUR' ? 'selected' : '' }}>EUR (€) — Euro</option>
            </select>
        </div>

        <div>
            <label for="theme_mode" class="block text-xs font-medium text-slate-600 dark:text-neutral-300 mb-1.5">Default Theme</label>
            <select id="theme_mode" name="theme_mode" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                <option value="system" {{ ($settings['theme_mode'] ?? 'system') === 'system' ? 'selected' : '' }}>System</option>
                <option value="dark" {{ ($settings['theme_mode'] ?? 'system') === 'dark' ? 'selected' : '' }}>Dark</option>
                <option value="light" {{ ($settings['theme_mode'] ?? 'system') === 'light' ? 'selected' : '' }}>Light</option>
            </select>
        </div>

        <div>
            <label for="accent_color" class="block text-xs font-medium text-slate-600 dark:text-neutral-300 mb-1.5">Accent Color</label>
            <select id="accent_color" name="accent_color" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                <option value="amber" {{ ($settings['accent_color'] ?? 'amber') === 'amber' ? 'selected' : '' }}>Amber</option>
                <option value="emerald" {{ ($settings['accent_color'] ?? 'amber') === 'emerald' ? 'selected' : '' }}>Emerald</option>
                <option value="sky" {{ ($settings['accent_color'] ?? 'amber') === 'sky' ? 'selected' : '' }}>Sky</option>
                <option value="rose" {{ ($settings['accent_color'] ?? 'amber') === 'rose' ? 'selected' : '' }}>Rose</option>
            </select>
        </div>

        <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold">Save Settings</button>
    </form>
</div>
@endsection