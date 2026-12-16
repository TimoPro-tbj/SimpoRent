<?php

namespace App\Http\Controllers;

use App\Models\StaffMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $request->user();
        $search = trim((string) $request->query('q', ''));

        $staff = StaffMember::where('owner_id', $owner->id)
            ->with(['user', 'team'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('email', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('role', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        $teams = Team::where('owner_id', $owner->id)->with('members')->get();

        return view('staff.index', [
            'owner' => $owner,
            'staff' => $staff,
            'teams' => $teams,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'in:manager,accountant,caretaker,member'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $owner = $request->user();
        $email = strtolower(trim($validated['email']));
        $defaultPassword = $validated['password'] ?? 'SimpoRent123';

        $account = User::where('email', $email)->first();

        if (! $account) {
            $account = User::create([
                'name' => Str::before($email, '@'),
                'email' => $email,
                'role' => $validated['role'],
                'password' => Hash::make($defaultPassword),
            ]);
        } else {
            $account->update([
                'role' => $validated['role'],
            ]);
        }

        StaffMember::create([
            'owner_id' => $owner->id,
            'user_id' => $account->id,
            'team_id' => $validated['team_id'] ?? null,
            'email' => $email,
            'name' => $account->name,
            'role' => $validated['role'],
            'last_signed_in_at' => null,
        ]);

        return redirect()->route('staff.index')->with('status', "Staff added ({$email}). Default sign-in password: {$defaultPassword}");
    }

    public function teams(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $teams = Team::where('owner_id', $request->user()->id)
            ->with('members')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->get();

        return view('staff.teams', [
            'teams' => $teams,
            'search' => $search,
        ]);
    }

    public function storeTeam(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:none,manager,accountant,caretaker,member'],
        ]);

        Team::create([
            'owner_id' => $request->user()->id,
            'name' => trim($validated['name']),
            'role' => $validated['role'],
        ]);

        return redirect()->route('teams.index')->with('status', 'Team created.');
    }
}