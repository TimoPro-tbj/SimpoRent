@extends('layouts.app', ['hideSidebar' => true, 'title' => 'Set Password — SimpoRent'])

@section('content')
<div class="min-h-[80vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-6 sm:p-8 space-y-6">
        <div class="space-y-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-500">Account Security</div>
            <h1 class="text-2xl font-bold tracking-tight">Set your password</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">Your email and phone number are verified. Choose a password for future sign-ins.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-red-500/10 border border-red-500/30 p-3 text-xs text-red-700 dark:text-red-300">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.setup.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="password" class="block text-xs font-semibold mb-1.5">New password</label>
                <input id="password" name="password" type="password" required minlength="6" autofocus placeholder="At least 6 characters" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold mb-1.5">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" placeholder="Repeat password" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2.5 text-sm">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 text-neutral-950 text-sm font-semibold hover:bg-amber-400 transition-colors">
                Save password &amp; continue
            </button>
        </form>
    </div>
</div>
@endsection