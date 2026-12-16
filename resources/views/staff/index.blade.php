@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Staff', 'url' => route('staff.index')],
    ]
])

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Staff</h1>
            <p class="text-sm text-slate-500 dark:text-neutral-400">Everyone who works in the organization, such as property managers, accountants, caretakers, and members.</p>
        </div>
        <button type="button" onclick="document.getElementById('add-staff-modal').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold self-start">
            + Add staff
        </button>
    </div>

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

    <div id="add-staff-modal" class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Add staff</h2>
                <button type="button" onclick="document.getElementById('add-staff-modal').classList.add('hidden')" class="text-xs px-2 py-1 rounded border border-slate-300 dark:border-neutral-700">X</button>
            </div>
            <p class="text-xs text-slate-500 dark:text-neutral-400">By the email they sign in with. They needn't have signed in before.</p>

            <form method="POST" action="{{ route('staff.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="staff_email" class="block text-xs font-semibold mb-1.5">Emails *</label>
                    <input id="staff_email" name="email" type="email" placeholder="e.g. name@example.com" required class="w-full rounded-xl border border-amber-500/60 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label for="staff_role" class="block text-xs font-semibold mb-1.5">Role across the organization *</label>
                    <select id="staff_role" name="role" required class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
                        <option value="manager">Manager</option>
                        <option value="accountant">Accountant</option>
                        <option value="caretaker">Caretaker</option>
                        <option value="member">Member</option>
                    </select>
                </div>

                <div>
                    <label for="staff_team" class="block text-xs font-semibold mb-1.5">Team (Optional)</label>
                    <select id="staff_team" name="team_id" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
                        <option value="">None</option>
                        @foreach ($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="staff_password" class="block text-xs font-semibold mb-1.5">Login Password (Default: SimpoRent123)</label>
                    <input id="staff_password" name="password" type="text" placeholder="SimpoRent123" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('add-staff-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold">Add</button>
                </div>
            </form>
        </div>
    </div>

    <form method="GET" action="{{ route('staff.index') }}" class="flex items-center gap-2 max-w-md">
        <input name="q" type="text" value="{{ $search }}" placeholder="Search by name or email" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 px-3.5 py-2 text-sm">
        <button type="submit" class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold">Search</button>
    </form>

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-neutral-800 text-xs text-slate-500 dark:text-neutral-400">
                        <th class="py-3 px-4">Name</th>
                        <th class="py-3 px-4">Email</th>
                        <th class="py-3 px-4 text-right">Role</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b border-slate-100 dark:border-neutral-800/70">
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <span class="h-8 w-8 rounded-full bg-sky-500/20 text-sky-400 font-bold flex items-center justify-center text-xs">
                                    {{ strtoupper(substr($owner->name, 0, 2)) }}
                                </span>
                                <span class="font-semibold">{{ $owner->name }}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-xs">{{ $owner->email }}</td>
                        <td class="py-3.5 px-4 text-right text-xs font-semibold">Owner</td>
                    </tr>

                    @foreach ($staff as $member)
                        <tr class="border-b border-slate-100 dark:border-neutral-800/70">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <span class="h-8 w-8 rounded-full bg-purple-500/20 text-purple-400 font-bold flex items-center justify-center text-xs">
                                        {{ strtoupper(substr($member->name ?? $member->email, 0, 1)) }}
                                    </span>
                                    <div>
                                        <div class="font-semibold">{{ $member->name ?? $member->email }}</div>
                                        <div class="text-xs text-slate-500 dark:text-neutral-400">
                                            {{ $member->last_signed_in_at ? 'Signed in ' . $member->last_signed_in_at->diffForHumans() : "Hasn't signed in yet" }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-xs">{{ $member->email }}</td>
                            <td class="py-3.5 px-4 text-right text-xs font-semibold capitalize">{{ $member->role }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection