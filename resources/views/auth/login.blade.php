@extends('layouts.app', ['hideSidebar' => true, 'title' => 'Sign In — SimpoRent'])

@section('content')
<div class="min-h-[80vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 sm:p-8 space-y-6">
        <div class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-500">SimpoRent Access</div>
            <h1 class="text-2xl font-bold tracking-tight">Sign in</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">Tenants sign in with the email and phone number registered by their landlord, then set a password.</p>
        </div>

        <div class="grid grid-cols-2 gap-2 text-xs">
            <button type="button" id="tab-tenant" onclick="switchLoginMode('tenant')" class="py-2 px-3 rounded-xl font-semibold bg-slate-900 text-white dark:bg-neutral-800">Tenant Login</button>
            <button type="button" id="tab-staff" onclick="switchLoginMode('staff')" class="py-2 px-3 rounded-xl font-medium border border-slate-200 dark:border-neutral-800 text-slate-600 dark:text-neutral-400">Landlord / Staff</button>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-red-500/10 border border-red-500/30 p-3 text-xs text-red-700 dark:text-red-300">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <input type="hidden" id="login-mode" name="mode" value="{{ old('mode', 'tenant') }}">

            <div>
                <label for="email" class="block text-xs font-semibold mb-1.5">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="tenant@example.com" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
            </div>

            <div id="tenant-phone-group">
                <label for="phone" class="block text-xs font-semibold mb-1.5">Registered phone number</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="+256 700 000 000" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
            </div>

            <div id="password-group">
                <label id="password-label" for="password" class="block text-xs font-semibold mb-1.5">Password (if already set)</label>
                <input id="password" name="password" type="password" placeholder="Leave blank on first sign-in to set password" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
                <p id="login-hint" class="text-[11px] text-slate-500 dark:text-neutral-400 mt-1">First-time tenants only enter their registered email and phone number, then set a password right after signing in.</p>
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-neutral-400">
                <input type="checkbox" name="remember" class="rounded border-slate-300 dark:border-neutral-700">
                <span>Keep me signed in</span>
            </label>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 text-neutral-950 text-sm font-semibold hover:bg-amber-400 transition-colors">
                Continue
            </button>
        </form>

        <div class="pt-2 border-t border-slate-100 dark:border-neutral-800 flex items-center justify-between text-xs text-slate-500 dark:text-neutral-400">
            <a href="{{ route('welcome') }}" class="hover:underline">Back to home</a>
            <a href="{{ route('register') }}" class="font-semibold text-amber-500 hover:underline">Register landlord account</a>
        </div>
    </div>
</div>

<script>
    function switchLoginMode(mode) {
        const modeInput = document.getElementById('login-mode');
        const tenantTab = document.getElementById('tab-tenant');
        const staffTab = document.getElementById('tab-staff');
        const phoneGroup = document.getElementById('tenant-phone-group');
        const phoneInput = document.getElementById('phone');
        const passwordInput = document.getElementById('password');
        const passwordLabel = document.getElementById('password-label');
        const hint = document.getElementById('login-hint');

        modeInput.value = mode;
        const isTenant = mode === 'tenant';

        tenantTab.className = isTenant
            ? 'py-2 px-3 rounded-xl font-semibold bg-slate-900 text-white dark:bg-neutral-800'
            : 'py-2 px-3 rounded-xl font-medium border border-slate-200 dark:border-neutral-800 text-slate-600 dark:text-neutral-400';
        staffTab.className = !isTenant
            ? 'py-2 px-3 rounded-xl font-semibold bg-slate-900 text-white dark:bg-neutral-800'
            : 'py-2 px-3 rounded-xl font-medium border border-slate-200 dark:border-neutral-800 text-slate-600 dark:text-neutral-400';

        phoneGroup.classList.toggle('hidden', !isTenant);
        phoneInput.required = isTenant;
        passwordInput.required = !isTenant;

        if (isTenant) {
            passwordLabel.textContent = 'Password (if already set)';
            passwordInput.placeholder = 'Leave blank on first sign-in to set password';
            hint.textContent = 'First-time tenants only enter their registered email and phone number, then set a password right after signing in.';
        } else {
            passwordLabel.textContent = 'Password';
            passwordInput.placeholder = '••••••••';
            hint.textContent = 'Enter your registered landlord or staff email and password.';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        switchLoginMode(document.getElementById('login-mode').value || 'tenant');
    });
</script>
@endsection