@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto space-y-10">
    <header class="bg-white rounded-xl border border-slate-200 px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="text-xl font-bold text-slate-900">SimpoRent</div>
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <a href="#how-it-works" class="text-slate-600 hover:text-slate-900">How It Works</a>
            <a href="#roles" class="text-slate-600 hover:text-slate-900">For Roles</a>
            <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-800 hover:bg-slate-50">Sign In</a>
            <a href="{{ route('register') }}" class="px-4 py-2 rounded-lg bg-slate-900 text-white hover:bg-slate-800">Create Landlord Account</a>
        </div>
    </header>

    <section class="bg-white rounded-xl border border-slate-200 p-6 md:p-12 space-y-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Property and Rental Management</p>
        <h1 class="text-3xl md:text-5xl font-bold text-slate-900 leading-tight max-w-4xl">
            Keep track of every building, unit, utility bill, and tenant balance without scattered notebooks.
        </h1>
        <p class="text-slate-600 text-sm md:text-base max-w-3xl leading-relaxed">
            SimpoRent helps landlords manage one or more properties, set up five or more units per building with defined rent amounts, add staff or managers, and log welcome SMS details for new tenants. Tenants get a clear view of their assigned unit, stay duration, utility bills, and payment options on both phones and computers.
        </p>
        <div class="flex flex-wrap gap-3 pt-2">
            <a href="{{ route('register') }}" class="px-6 py-3 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">Start as a Landlord</a>
            <a href="{{ route('login') }}" class="px-6 py-3 rounded-lg border border-slate-300 text-slate-800 text-sm font-medium hover:bg-slate-50">Tenant & Staff Login</a>
        </div>
    </section>

    <section id="roles" class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Landlords</h2>
            <p class="text-sm text-slate-600 leading-relaxed">
                Register an account, create named properties with addresses, add as many units as each building needs, set rent amounts, appoint staff, and configure system settings.
            </p>
            <ul class="text-sm text-slate-700 space-y-1.5 list-disc list-inside">
                <li>Multiple properties per landlord</li>
                <li>Five or more units per building</li>
                <li>Tenant onboarding and SMS log records</li>
            </ul>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Managers and Staff</h2>
            <p class="text-sm text-slate-600 leading-relaxed">
                Log in with staff credentials to help day-to-day operations, check unit occupancy, track utility entries, and assist with tenant records.
            </p>
            <ul class="text-sm text-slate-700 space-y-1.5 list-disc list-inside">
                <li>Separate staff login role</li>
                <li>Supports shared building management</li>
                <li>Works on mobile browsers and laptops</li>
            </ul>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
            <h2 class="text-lg font-bold text-slate-900">Tenants</h2>
            <p class="text-sm text-slate-600 leading-relaxed">
                Sign in with credentials shared via welcome SMS to check property and unit details, how long you have stayed, utility charges, outstanding balances, and payment flows.
            </p>
            <ul class="text-sm text-slate-700 space-y-1.5 list-disc list-inside">
                <li>Unit, address, and stay duration view</li>
                <li>Utilities and balance breakdown</li>
                <li>Simulated MTN, Airtel, and card checkout</li>
            </ul>
        </div>
    </section>

    <section id="how-it-works" class="bg-white rounded-xl border border-slate-200 p-6 md:p-8 space-y-6">
        <div class="space-y-1">
            <h2 class="text-xl font-bold text-slate-900">How the Workflow Runs</h2>
            <p class="text-sm text-slate-600">Built to stay simple from first setup through daily rent and utility tracking.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
            <div class="rounded-lg border border-slate-200 p-4 space-y-1">
                <div class="font-bold text-slate-900">1. Create Account</div>
                <p class="text-slate-600">A landlord signs up and sets property and system preferences.</p>
            </div>
            <div class="rounded-lg border border-slate-200 p-4 space-y-1">
                <div class="font-bold text-slate-900">2. Add Buildings & Units</div>
                <p class="text-slate-600">Add property names, addresses, and units with defined rent amounts.</p>
            </div>
            <div class="rounded-lg border border-slate-200 p-4 space-y-1">
                <div class="font-bold text-slate-900">3. Assign Tenants</div>
                <p class="text-slate-600">Link tenants to units, record utility bills, and log welcome SMS login info.</p>
            </div>
            <div class="rounded-lg border border-slate-200 p-4 space-y-1">
                <div class="font-bold text-slate-900">4. Track & Pay</div>
                <p class="text-slate-600">Tenants view balances and test simulated payment options anytime.</p>
            </div>
        </div>
    </section>
</div>
@endsection