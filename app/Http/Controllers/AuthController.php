<?php

namespace App\Http\Controllers;

use App\Models\StaffMember;
use App\Models\TenantAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showWelcome(): View
    {
        return view('welcome', ['hideSidebar' => true]);
    }

    public function showLogin(): View
    {
        return view('auth.login', ['hideSidebar' => true]);
    }

    public function showRegister(): View
    {
        return view('auth.register', ['hideSidebar' => true]);
    }

    public function registerLandlord(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'role' => 'landlord',
            'password' => Hash::make($validated['password']),
            'must_set_password' => false,
        ]);

        Auth::login($user);

        return redirect()->route('dashboard');
    }

    public function login(Request $request): RedirectResponse
    {
        $mode = $request->input('mode', 'tenant');

        if ($mode === 'tenant') {
            $validated = $request->validate([
                'email' => ['required', 'email'],
                'phone' => ['required', 'string'],
                'password' => ['nullable', 'string'],
            ]);

            $email = strtolower(trim($validated['email']));
            $phone = trim($validated['phone']);
            $normalizedPhone = preg_replace('/\s+/', '', $phone);

            $user = User::where('role', 'tenant')
                ->where('email', $email)
                ->where(function ($q) use ($phone, $normalizedPhone) {
                    $q->where('phone', $phone)
                        ->orWhere('phone', $normalizedPhone);
                })
                ->first();

            $hasAssignment = $user
                ? TenantAssignment::where('user_id', $user->id)->exists()
                : false;

            if (! $user || ! $hasAssignment) {
                return back()->withErrors([
                    'email' => 'No tenant account matches both that email and phone number.',
                ])->onlyInput('email', 'phone');
            }

            if ((bool) $user->must_set_password) {
                Auth::login($user, $request->boolean('remember'));
                $request->session()->regenerate();

                return redirect()->route('password.setup.show');
            }

            if (empty($validated['password'])) {
                $user->update(['must_set_password' => true]);
                Auth::login($user, $request->boolean('remember'));
                $request->session()->regenerate();

                return redirect()->route('password.setup.show');
            }

            if (! Hash::check($validated['password'], $user->password)) {
                return back()->withErrors([
                    'password' => 'Incorrect password for this account.',
                ])->onlyInput('email', 'phone');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->route('tenant.portal');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt(['email' => strtolower(trim($credentials['email'])), 'password' => $credentials['password']], $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            StaffMember::where('user_id', $user->id)
                ->orWhere('email', $user->email)
                ->update(['last_signed_in_at' => now()]);

            if ((bool) $user->must_set_password) {
                return redirect()->route('password.setup.show');
            }

            if ($user->role === 'tenant') {
                return redirect()->route('tenant.portal');
            }

            return redirect()->route('dashboard');
        }

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function showSetPassword(): View
    {
        return view('auth.set-password', ['hideSidebar' => true, 'title' => 'Set Password — SimpoRent']);
    }

    public function storeSetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
            'must_set_password' => false,
        ]);

        if ($user->role === 'tenant') {
            return redirect()->route('tenant.portal')->with('status', 'Password set. Welcome to your tenant portal.');
        }

        return redirect()->route('dashboard')->with('status', 'Password set.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }
}
