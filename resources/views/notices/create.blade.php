@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Notices', 'url' => route('notices.index')],
        ['label' => 'New notice', 'url' => route('notices.create')],
    ]
])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="space-y-1">
        <h1 class="text-3xl font-bold tracking-tight">Write notice</h1>
        <p class="text-sm text-slate-500 dark:text-neutral-400">The letter is addressed to the tenant at their property. Save it as a draft, check it, then issue it[cite: 13].</p>
    </div>

    <div class="inline-flex rounded-xl bg-white dark:bg-neutral-900 border border-slate-200 dark:border-neutral-800 p-1 text-xs">
        <button type="button" id="btn-edit-mode" onclick="toggleNoticeMode('edit')" class="px-3.5 py-1.5 rounded-lg font-semibold bg-neutral-800 text-white">edit</button>
        <button type="button" id="btn-preview-mode" onclick="toggleNoticeMode('preview')" class="px-3.5 py-1.5 rounded-lg text-slate-500 dark:text-neutral-400">preview</button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-500/10 border border-red-500/30 p-3 text-sm text-red-700 dark:text-red-300">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form id="notice-form" method="POST" action="{{ route('notices.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="tenant_assignment_id" class="block text-xs font-semibold mb-1.5">Tenant *</label>
            <select id="tenant_assignment_id" name="tenant_assignment_id" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 px-3.5 py-2.5 text-sm">
                <option value="">Choose from tenants</option>
                @foreach ($assignments as $assignment)
                    <option value="{{ $assignment->id }}" data-tenant-name="{{ $assignment->tenant->name }}" data-property-name="{{ $assignment->unit->property->name }}" data-address="{{ $assignment->unit->property->address }}" data-rent="{{ number_format($assignment->unit->rent_amount) }}" {{ old('tenant_assignment_id') == $assignment->id ? 'selected' : '' }}>
                        {{ $assignment->tenant->name }} — {{ $assignment->unit->property->name }} ({{ $assignment->unit->unit_number }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="notice_type" class="block text-xs font-semibold mb-1.5">Notice *</label>
            <select id="notice_type" name="notice_type" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 px-3.5 py-2.5 text-sm">
                <option value="Demand for arrears and notice to vacate" {{ old('notice_type') === 'Demand for arrears and notice to vacate' ? 'selected' : '' }}>Demand for arrears and notice to vacate</option>
                <option value="Notice of rent review" {{ old('notice_type') === 'Notice of rent review' ? 'selected' : '' }}>Notice of rent review</option>
                <option value="Reminder of unpaid rent" {{ old('notice_type') === 'Reminder of unpaid rent' ? 'selected' : '' }}>Reminder of unpaid rent</option>
            </select>
        </div>

        <div>
            <label for="notice_date" class="block text-xs font-semibold mb-1.5">Date of notice *</label>
            <input id="notice_date" name="notice_date" type="date" value="{{ old('notice_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 px-3.5 py-2.5 text-sm">
        </div>

        <div>
            <label for="rent_unpaid_since" class="block text-xs font-semibold mb-1.5">Rent unpaid since</label>
            <input id="rent_unpaid_since" name="rent_unpaid_since" type="date" value="{{ old('rent_unpaid_since') }}" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 px-3.5 py-2.5 text-sm">
            <div class="text-xs text-slate-500 dark:text-neutral-400 mt-1">When the earliest unpaid rent fell due[cite: 13].</div>
        </div>

        <div>
            <label for="daily_accrues_from" class="block text-xs font-semibold mb-1.5">Daily rent accrues from</label>
            <input id="daily_accrues_from" name="daily_accrues_from" type="date" value="{{ old('daily_accrues_from') }}" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 px-3.5 py-2.5 text-sm">
            <div class="text-xs text-slate-500 dark:text-neutral-400 mt-1">The day after the last period already billed[cite: 13].</div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" name="action" value="draft" class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold">Save Draft</button>
            <button type="submit" name="action" value="issue" class="px-5 py-2.5 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold">Issue Notice</button>
        </div>
    </form>

    <div id="notice-preview-box" class="hidden bg-white text-neutral-900 rounded-xl p-6 sm:p-10 space-y-5 shadow">
        <div class="flex justify-between items-start border-b border-neutral-300 pb-4">
            <div class="font-bold text-lg">{{ auth()->user()->name }}</div>
            <div class="text-right text-xs">
                <div class="font-bold">Notice</div>
                <div id="preview-date">{{ now()->format('d M Y') }}</div>
            </div>
        </div>
        <div class="text-xs space-y-0.5">
            <div id="preview-tenant" class="font-semibold">Tenant Name</div>
            <div id="preview-property">Property Name</div>
            <div id="preview-address">Address</div>
        </div>
        <div class="text-xs font-bold uppercase underline" id="preview-heading">RE: DEMAND FOR ARREARS AND NOTICE TO VACATE</div>
        <p class="text-xs leading-relaxed">
            This notice is issued regarding your tenancy under the terms recorded in SimpoRent. Please review your balance and payment schedule accordingly.
        </p>
    </div>
</div>

<script>
    function toggleNoticeMode(mode) {
        const form = document.getElementById('notice-form');
        const preview = document.getElementById('notice-preview-box');
        const editBtn = document.getElementById('btn-edit-mode');
        const previewBtn = document.getElementById('btn-preview-mode');

        const isPreview = mode === 'preview';
        form.classList.toggle('hidden', isPreview);
        preview.classList.toggle('hidden', !isPreview);

        editBtn.className = isPreview
            ? 'px-3.5 py-1.5 rounded-lg text-slate-500 dark:text-neutral-400'
            : 'px-3.5 py-1.5 rounded-lg font-semibold bg-neutral-800 text-white';
        previewBtn.className = isPreview
            ? 'px-3.5 py-1.5 rounded-lg font-semibold bg-neutral-800 text-white'
            : 'px-3.5 py-1.5 rounded-lg text-slate-500 dark:text-neutral-400';

        if (isPreview) {
            const select = document.getElementById('tenant_assignment_id');
            const opt = select.options[select.selectedIndex];
            document.getElementById('preview-tenant').textContent = opt?.dataset.tenantName || 'Tenant Name';
            document.getElementById('preview-property').textContent = opt?.dataset.propertyName || 'Property Name';
            document.getElementById('preview-address').textContent = opt?.dataset.address || '';
            document.getElementById('preview-date').textContent = document.getElementById('notice_date').value || '';
            document.getElementById('preview-heading').textContent = 'RE: ' + document.getElementById('notice_type').value.toUpperCase();
        }
    }
</script>
@endsection