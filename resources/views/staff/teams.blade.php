@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Teams', 'url' => route('teams.index')],
    ]
])

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Teams</h1>
            <p class="text-sm text-slate-500 dark:text-neutral-400">Groups of staff who share a role, such as everyone who works at one branch.</p>
        </div>
        <button type="button" onclick="document.getElementById('new-team-modal').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold self-start">
            + New team
        </button>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    <div id="new-team-modal" class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 space-y-4">
        <h2 class="text-base font-semibold">New team</h2>
        <p class="text-xs text-slate-500 dark:text-neutral-400">Everyone in a team holds the role the team holds.</p>
        <form method="POST" action="{{ route('teams.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label for="team_name" class="block text-xs font-semibold mb-1.5">Name *</label>
                <input id="team_name" name="name" type="text" placeholder="e.g. Caretakers or Accounts" required class="w-full rounded-xl border border-amber-500/60 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="team_role" class="block text-xs font-semibold mb-1.5">Role across the organization</label>
                <select id="team_role" name="role" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                    <option value="none">None — Hold no role through this team</option>
                    <option value="manager">Manager</option>
                    <option value="accountant">Accountant</option>
                    <option value="caretaker">Caretaker</option>
                    <option value="member">Member</option>
                </select>
            </div>
            <div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold">Make team</button>
            </div>
        </form>
    </div>

    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-neutral-800 text-xs text-slate-500 dark:text-neutral-400">
                        <th class="py-3 px-4">Team</th>
                        <th class="py-3 px-4">Role</th>
                        <th class="py-3 px-4 text-right">Members</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($teams as $team)
                        <tr class="border-b border-slate-100 dark:border-neutral-800/70">
                            <td class="py-3.5 px-4 font-semibold">{{ $team->name }}</td>
                            <td class="py-3.5 px-4 text-xs capitalize">{{ $team->role }}</td>
                            <td class="py-3.5 px-4 text-right text-xs">{{ $team->members->count() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 px-4 text-center text-sm text-slate-500 dark:text-neutral-400">No teams yet. Make a team, add staff, then give it a role.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection