@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto bg-white rounded-xl border border-slate-200 p-6 md:p-8 space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold text-slate-900">Create Landlord Account</h1>
        <p class="text-sm text-slate-600">Set up your account to start adding properties and units.</p>
    </div>

    @if ($errors->any())
        <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
        @csrf
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-slate-900">
        </div>

        <div>
            <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Phone Number</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-slate-900">
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-slate-900">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password (minimum 6 characters)</label>
            <input id="password" name="password" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-slate-900">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-slate-900">
        </div>

        <button type="submit" class="w-full py-2.5 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">Create Account</button>
    </form>

    <p class="text-sm text-slate-600 text-center">
        Already have an account? <a href="{{ route('login') }}" class="font-medium text-slate-900 underline">Sign in</a>
    </p>
</div>
@endsection