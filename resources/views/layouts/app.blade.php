<!DOCTYPE html>
@php
    $savedSettings = \App\Models\Setting::pluck('value', 'key');
    $themeMode = $savedSettings['theme_mode'] ?? 'system';
    $accentColor = $savedSettings['accent_color'] ?? 'amber';
    $currencyCode = $savedSettings['currency'] ?? 'UGX';

    $accentClasses = match($accentColor) {
        'emerald' => 'bg-emerald-500 text-neutral-950',
        'sky' => 'bg-sky-500 text-neutral-950',
        'rose' => 'bg-rose-500 text-white',
        default => 'bg-amber-500 text-neutral-950',
    };

    $breadcrumbs = $breadcrumbs ?? [['label' => 'Dashboard', 'url' => route('dashboard')]];
    $tenantTab = request()->query('tab', 'overview');
    $openIssuesBadge = \Illuminate\Support\Facades\Schema::hasTable('tenant_issues')
        ? \App\Models\TenantIssue::where('status', 'open')->count()
        : 0;

    $monthElapsedUnpaidAssignments = $monthElapsedUnpaidAssignments ?? (function () {
        $authUser = auth()->user();
        if (! $authUser) {
            return collect();
        }

        $staffLink = \App\Models\StaffMember::where('user_id', $authUser->id)
            ->orWhere('email', $authUser->email)
            ->first();
        $ownerId = $staffLink ? $staffLink->owner_id : $authUser->id;
        $propertyIds = \App\Models\Property::where('user_id', $ownerId)->pluck('id');
        $unitIds = \App\Models\Unit::whereIn('property_id', $propertyIds)->pluck('id');

        return \App\Models\TenantAssignment::whereIn('unit_id', $unitIds)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<=', now()->subMonth()->toDateString())
            ->where('balance', '>', 0)
            ->with(['user', 'unit.property'])
            ->orderBy('start_date')
            ->get();
    })();
@endphp
<html lang="en" id="simpo-html" data-theme-pref="{{ $themeMode }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'SimpoRent' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class'
        };
    </script>
    <script>
        (function () {
            const saved = localStorage.getItem('simpo_theme_mode') || document.getElementById('simpo-html').dataset.themePref || 'system';
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const useDark = saved === 'dark' || (saved === 'system' && prefersDark);
            document.documentElement.classList.toggle('dark', useDark);
        })();
    </script>
</head>
<body class="bg-slate-100 text-slate-900 dark:bg-neutral-950 dark:text-neutral-100 min-h-screen lg:h-screen lg:overflow-hidden">
    @php
        $showNav = auth()->check() && !($hideSidebar ?? false);
        $isTenantUser = auth()->check() && auth()->user()->role === 'tenant';
    @endphp

    <div class="min-h-screen lg:h-full flex">
        @if($showNav)
            <div id="mobile-backdrop" onclick="toggleMobileSidebar()" class="fixed inset-0 bg-black/60 z-30 hidden lg:hidden print:hidden"></div>

            <aside id="main-sidebar" class="fixed inset-y-0 left-0 z-40 w-52 bg-white dark:bg-neutral-900 border-r border-slate-200 dark:border-neutral-800 flex flex-col justify-between h-screen overflow-y-auto transform -translate-x-full lg:translate-x-0 lg:static transition-all duration-200 print:hidden">
                <div class="p-2.5 space-y-2.5">
                    <div class="flex items-center justify-between px-1.5 py-0.5">
                        <a href="{{ $isTenantUser ? route('tenant.portal') : route('dashboard') }}" class="flex items-center gap-2 min-w-0">
                            <span class="h-7 w-7 shrink-0 rounded-lg font-bold flex items-center justify-center text-xs {{ $accentClasses }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" />
                                </svg>
                            </span>
                            <span class="sidebar-label font-bold text-sm tracking-tight truncate">SimpoRent</span>
                        </a>
                        <button type="button" onclick="toggleMobileSidebar()" class="lg:hidden p-1 rounded border border-slate-300 dark:border-neutral-700 text-xs" aria-label="Close menu">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="sidebar-label px-2 py-1.5 rounded-lg bg-slate-100 dark:bg-neutral-800/80 border border-slate-200 dark:border-neutral-700 text-xs font-semibold flex items-center justify-between gap-1">
                        <span class="flex items-center gap-1.5 truncate">
                            <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span class="truncate">{{ auth()->user()->name }}</span>
                        </span>
                        <span class="text-[10px] text-slate-400 shrink-0">{{ $currencyCode }}</span>
                    </div>

                    <nav class="space-y-2.5 text-[13px]">
                        @if($isTenantUser)
                            <div class="space-y-0.5">
                                <a href="{{ route('tenant.portal', ['tab' => 'overview']) }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('tenant.portal') && $tenantTab === 'overview' ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" />
                                    </svg>
                                    <span class="sidebar-label truncate">My Unit</span>
                                </a>
                                <a href="{{ route('tenant.portal', ['tab' => 'pay']) }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('tenant.portal') && $tenantTab === 'pay' ? 'bg-amber-500 text-neutral-950 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Payments</span>
                                </a>
                                <a href="{{ route('tenant.portal', ['tab' => 'issues']) }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('tenant.portal') && $tenantTab === 'issues' ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Issues</span>
                                </a>
                            </div>
                        @else
                            <div class="space-y-0.5">
                                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 16a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-3zM14 13a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1v-6z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Dashboard</span>
                                </a>
                                <a href="{{ route('properties.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('properties.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    <span class="sidebar-label truncate">Properties</span>
                                </a>
                                <a href="{{ route('tenants.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('tenants.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Tenants</span>
                                </a>
                                <a href="{{ route('payments.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('payments.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Payments</span>
                                </a>
                                <a href="{{ route('utilities.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('utilities.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Utilities</span>
                                </a>
                                <a href="{{ route('notices.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('notices.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Notices</span>
                                </a>
                                <a href="{{ route('issues.index') }}" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('issues.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <span class="flex items-center gap-2 min-w-0">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                        </svg>
                                        <span class="sidebar-label truncate">Issues</span>
                                    </span>
                                    @if($openIssuesBadge > 0)
                                        <span class="sidebar-label px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-red-500 text-white">{{ $openIssuesBadge }}</span>
                                    @endif
                                </a>
                            </div>

                            <div class="space-y-0.5 pt-1 border-t border-slate-100 dark:border-neutral-800/70">
                                <div class="sidebar-label px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">People</div>
                                <a href="{{ route('staff.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('staff.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Staff</span>
                                </a>
                                <a href="{{ route('teams.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('teams.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Teams</span>
                                </a>
                            </div>

                            <div class="space-y-0.5 pt-1 border-t border-slate-100 dark:border-neutral-800/70">
                                <div class="sidebar-label px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Settings</div>
                                <a href="{{ route('settings.edit') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="sidebar-label truncate">Currencies</span>
                                </a>
                                <a href="{{ route('audit-logs.index') }}" class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg {{ request()->routeIs('audit-logs.*') ? 'bg-slate-900 text-white dark:bg-neutral-800 font-semibold' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800/60' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                    </svg>
                                    <span class="sidebar-label truncate">Audit log</span>
                                </a>
                            </div>
                        @endif
                    </nav>
                </div>

                <div class="p-2.5 border-t border-slate-200 dark:border-neutral-800 space-y-1.5 shrink-0">
                    <div class="sidebar-label px-1 text-[11px] text-slate-500 dark:text-neutral-400 truncate">{{ auth()->user()->email }}</div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full px-2.5 py-1.5 rounded-lg bg-slate-900 text-white dark:bg-neutral-800 dark:hover:bg-neutral-700 text-xs font-medium flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            </aside>
        @endif

        <div class="flex-1 flex flex-col min-w-0 lg:h-full lg:overflow-y-auto">
            @if($showNav)
                <header class="h-12 shrink-0 bg-white dark:bg-neutral-950 border-b border-slate-200 dark:border-neutral-800 px-4 lg:px-5 flex items-center justify-between gap-2 print:hidden">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" onclick="toggleMobileSidebar()" class="lg:hidden px-2 py-1 rounded-lg border border-slate-300 dark:border-neutral-700 text-xs font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span>Menu</span>
                        </button>
                        <button type="button" onclick="toggleDesktopCollapse()" class="hidden lg:inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-slate-300 dark:border-neutral-700 text-xs font-medium" title="Toggle sidebar">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16" />
                            </svg>
                            <span>Sidebar</span>
                        </button>

                        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs sm:text-sm truncate">
                            <a href="{{ $isTenantUser ? route('tenant.portal') : route('dashboard') }}" class="font-semibold text-slate-900 dark:text-neutral-100 hover:underline">SimpoRent</a>
                            @foreach($breadcrumbs as $crumb)
                                <span class="text-slate-400 dark:text-neutral-600">/</span>
                                @if(!empty($crumb['url']) && !$loop->last)
                                    <a href="{{ $crumb['url'] }}" class="text-slate-500 dark:text-neutral-400 hover:text-slate-900 dark:hover:text-white truncate">{{ $crumb['label'] }}</a>
                                @else
                                    <span class="text-slate-700 dark:text-neutral-200 font-medium truncate">{{ $crumb['label'] }}</span>
                                @endif
                            @endforeach
                        </nav>
                    </div>

                    <div class="flex items-center gap-1 bg-slate-100 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-800 rounded-full p-0.5 text-[11px] shrink-0">
                        <button type="button" data-theme-btn="light" onclick="setThemeMode('light')" class="px-2 py-0.5 rounded-full font-medium text-slate-600 dark:text-neutral-400 flex items-center gap-1" title="Light mode">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span>Light</span>
                        </button>
                        <button type="button" data-theme-btn="system" onclick="setThemeMode('system')" class="px-2 py-0.5 rounded-full font-medium text-slate-600 dark:text-neutral-400 flex items-center gap-1" title="System theme">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span>Auto</span>
                        </button>
                        <button type="button" data-theme-btn="dark" onclick="setThemeMode('dark')" class="px-2 py-0.5 rounded-full font-medium text-slate-600 dark:text-neutral-400 flex items-center gap-1" title="Dark mode">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                            <span>Dark</span>
                        </button>
                    </div>
                </header>
            @endif

            <main class="flex-1 p-4 sm:p-5 lg:p-6 {{ $showNav ? 'pb-16 lg:pb-6' : '' }}">
                @yield('content')
            </main>
        </div>
    </div>

    @if($showNav)
        <nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white dark:bg-neutral-900 border-t border-slate-200 dark:border-neutral-800 flex justify-around py-1.5 text-xs z-20 print:hidden">
            @if($isTenantUser)
                <a href="{{ route('tenant.portal', ['tab' => 'overview']) }}" class="px-2.5 py-1 {{ $tenantTab === 'overview' ? 'font-bold text-amber-500' : '' }} flex flex-col items-center gap-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" />
                    </svg>
                    <span>My Unit</span>
                </a>
                <a href="{{ route('tenant.portal', ['tab' => 'pay']) }}" class="px-2.5 py-1 {{ $tenantTab === 'pay' ? 'font-bold text-amber-500' : '' }} flex flex-col items-center gap-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>Payments</span>
                </a>
                <a href="{{ route('tenant.portal', ['tab' => 'issues']) }}" class="px-2.5 py-1 {{ $tenantTab === 'issues' ? 'font-bold text-amber-500' : '' }} flex flex-col items-center gap-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span>Issues</span>
                </a>
            @else
                <a href="{{ route('dashboard') }}" class="px-2.5 py-1 font-semibold flex flex-col items-center gap-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 16a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-3zM14 13a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1v-6z" />
                    </svg>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('properties.index') }}" class="px-2.5 py-1 flex flex-col items-center gap-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Properties</span>
                </a>
                <a href="{{ route('issues.index') }}" class="px-2.5 py-1 flex flex-col items-center gap-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span>Issues</span>
                </a>
                <a href="{{ route('audit-logs.index') }}" class="px-2.5 py-1 flex flex-col items-center gap-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Audit</span>
                </a>
            @endif
        </nav>
    @endif

    <script>
        function applyThemePreference(mode) {
            const html = document.getElementById('simpo-html');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const shouldUseDark = mode === 'dark' || (mode === 'system' && prefersDark);
            html.classList.toggle('dark', shouldUseDark);

            document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
                const active = btn.getAttribute('data-theme-btn') === mode;
                btn.classList.toggle('bg-white', active && !shouldUseDark);
                btn.classList.toggle('bg-neutral-800', active && shouldUseDark);
                btn.classList.toggle('text-slate-900', active && !shouldUseDark);
                btn.classList.toggle('text-white', active && shouldUseDark);
            });
        }

        function setThemeMode(mode) {
            localStorage.setItem('simpo_theme_mode', mode);
            applyThemePreference(mode);
        }

        function toggleMobileSidebar() {
            const sidebar = document.getElementById('main-sidebar');
            const backdrop = document.getElementById('mobile-backdrop');
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        function toggleDesktopCollapse() {
            const sidebar = document.getElementById('main-sidebar');
            const labels = document.querySelectorAll('.sidebar-label');
            if (!sidebar) return;
            const isCollapsed = sidebar.classList.toggle('lg:w-14');
            sidebar.classList.toggle('lg:w-52', !isCollapsed);
            labels.forEach((el) => el.classList.toggle('lg:hidden', isCollapsed));
        }

        document.addEventListener('DOMContentLoaded', () => {
            const initialMode = localStorage.getItem('simpo_theme_mode') || document.getElementById('simpo-html').dataset.themePref || 'system';
            applyThemePreference(initialMode);
        });
    </script>
</body>
</html>
