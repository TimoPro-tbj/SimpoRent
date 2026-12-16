@extends('layouts.app', [
    'breadcrumbs' => [
        ['label' => 'Tenant Portal', 'url' => route('tenant.portal')],
    ]
])

@section('content')
@php
    $currency = $settings['currency'] ?? 'UGX';
    $symbol = match($currency) {
        'GHS' => 'GH₵',
        'USD' => '$',
        'KES' => 'KSh',
        'EUR' => '€',
        default => 'UGX',
    };
    $activeTab = request()->query('tab', 'overview');
    $balance = (float) ($assignment?->balance ?? 0);
    $payments = $assignment?->unit?->payments?->sortByDesc('created_at')->take(8) ?? collect();
    $utilityBills = $assignment?->unit?->utilityBills?->sortByDesc('created_at') ?? collect();
    $repliedIssuesCount = ($issues ?? collect())->whereNotNull('landlord_reply')->count();
@endphp

<div class="max-w-5xl mx-auto space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight">Tenant Portal</h1>
            <p class="text-xs text-slate-500 dark:text-neutral-400">Welcome, {{ $assignment?->user?->name ?? auth()->user()->name }}</p>
        </div>
        @if ($repliedIssuesCount > 0)
            <a href="{{ route('tenant.portal', ['tab' => 'issues']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                <span>{{ $repliedIssuesCount }} management reply alert(s)</span>
            </a>
        @endif
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-2.5 text-xs sm:text-sm text-emerald-700 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl bg-red-500/10 border border-red-500/30 p-3 text-xs text-red-700 dark:text-red-300">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <a href="{{ route('tenant.portal', ['tab' => 'overview']) }}" class="bg-white dark:bg-neutral-900 rounded-2xl border {{ $activeTab === 'overview' ? 'border-amber-500' : 'border-slate-200 dark:border-neutral-800' }} p-4 space-y-1 hover:border-amber-500 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Assigned Property &amp; Unit</div>
            @if ($assignment && $assignment->unit)
                <div class="text-lg font-bold truncate">{{ $assignment->unit->property?->name }} — {{ $assignment->unit->unit_number }}</div>
                <div class="text-xs text-slate-500 dark:text-neutral-400 truncate">{{ $assignment->unit->property?->location ?? 'Active tenancy' }}</div>
            @else
                <div class="text-lg font-bold">Not assigned yet</div>
                <div class="text-xs text-slate-500 dark:text-neutral-400">Address will appear once assigned</div>
            @endif
        </a>

        <a href="{{ route('tenant.portal', ['tab' => 'pay']) }}" class="bg-white dark:bg-neutral-900 rounded-2xl border {{ $activeTab === 'pay' ? 'border-amber-500' : 'border-slate-200 dark:border-neutral-800' }} p-4 space-y-1 hover:border-amber-500 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Outstanding Balance</span>
                <span class="text-[11px] font-semibold text-amber-500">Pay now &rarr;</span>
            </div>
            <div class="text-lg font-bold text-amber-500">{{ $symbol }} {{ number_format($balance) }}</div>
            <div class="text-xs text-slate-500 dark:text-neutral-400">Includes rent and unpaid utilities</div>
        </a>

        <a href="{{ route('tenant.portal', ['tab' => 'issues']) }}" class="bg-white dark:bg-neutral-900 rounded-2xl border {{ $activeTab === 'issues' ? 'border-amber-500' : 'border-slate-200 dark:border-neutral-800' }} p-4 space-y-1 hover:border-amber-500 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Stay &amp; Support</span>
                <span class="text-[11px] font-semibold text-slate-400">{{ ($issues ?? collect())->count() }} issues</span>
            </div>
            <div class="text-lg font-bold">{{ $stayDays ?? 0 }} days</div>
            <div class="text-xs text-slate-500 dark:text-neutral-400">Calculated from move-in date</div>
        </a>
    </div>

    @if ($activeTab === 'pay')
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
            <div class="lg:col-span-3 bg-gradient-to-br from-neutral-900 via-neutral-900 to-amber-950/40 text-white rounded-2xl border border-amber-500/40 p-5 sm:p-6 space-y-5 shadow-lg">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/20 text-amber-400">
                            SimpoRent Express Pay
                        </span>
                        <h2 class="text-lg font-bold mt-2">Settle Rent &amp; Utilities</h2>
                        <p class="text-xs text-neutral-400">Instant balance deduction &amp; digital receipt.</p>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] uppercase tracking-wider text-neutral-400">Amount Due</div>
                        <div class="text-xl font-extrabold text-amber-400">{{ $symbol }} {{ number_format($balance) }}</div>
                    </div>
                </div>

                @if ($assignment)
                    <div class="grid grid-cols-3 gap-2.5">
                        <button type="button" onclick="pickTenantMethod('MTN Mobile Money')" data-tenant-pay="MTN Mobile Money" class="text-left p-3 rounded-xl border-2 border-amber-500 bg-amber-500/15 transition-all">
                            <div class="text-xs font-bold text-amber-400">MTN MoMo</div>
                            <div class="text-[10px] text-neutral-400 mt-0.5">Mobile wallet</div>
                        </button>
                        <button type="button" onclick="pickTenantMethod('Airtel Money')" data-tenant-pay="Airtel Money" class="text-left p-3 rounded-xl border border-neutral-700 bg-neutral-950/60 hover:border-neutral-500 transition-all">
                            <div class="text-xs font-bold text-white">Airtel Money</div>
                            <div class="text-[10px] text-neutral-400 mt-0.5">Instant push</div>
                        </button>
                        <button type="button" onclick="pickTenantMethod('Card / Bank')" data-tenant-pay="Card / Bank" class="text-left p-3 rounded-xl border border-neutral-700 bg-neutral-950/60 hover:border-neutral-500 transition-all">
                            <div class="text-xs font-bold text-white">Visa / Bank</div>
                            <div class="text-[10px] text-neutral-400 mt-0.5">Card transfer</div>
                        </button>
                    </div>

                    @if ($balance > 0)
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="text-neutral-400">Quick fill:</span>
                            <button type="button" onclick="setPayAmount({{ $balance }})" class="px-2.5 py-1 rounded-lg bg-neutral-800 hover:bg-neutral-700 font-semibold text-amber-400">Full ({{ $symbol }} {{ number_format($balance) }})</button>
                            <button type="button" onclick="setPayAmount({{ round($balance / 2, 2) }})" class="px-2.5 py-1 rounded-lg bg-neutral-800 hover:bg-neutral-700 font-medium text-neutral-200">50% ({{ $symbol }} {{ number_format(round($balance / 2, 2)) }})</button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('tenant.pay') }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="amount" class="block text-xs font-semibold text-neutral-300 mb-1">Amount ({{ $symbol }})</label>
                                <input id="amount" name="amount" type="number" step="0.01" min="1" value="{{ $balance > 0 ? $balance : '' }}" required placeholder="Enter amount" class="w-full rounded-xl border border-neutral-700 bg-neutral-950 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none">
                            </div>
                            <div>
                                <label for="method" class="block text-xs font-semibold text-neutral-300 mb-1">Selected Channel</label>
                                <input id="method" name="method" type="text" value="MTN Mobile Money" readonly class="w-full rounded-xl border border-neutral-700 bg-neutral-950/80 px-3.5 py-2.5 text-sm text-amber-400 font-semibold">
                            </div>
                        </div>

                        <button type="submit" class="w-full py-3 rounded-xl bg-amber-500 text-neutral-950 text-xs sm:text-sm font-bold hover:bg-amber-400 transition-colors">
                            Confirm &amp; Pay {{ $symbol }}
                        </button>
                    </form>
                @else
                    <p class="text-xs text-neutral-400">Your payment card will activate once your unit is assigned.</p>
                @endif
            </div>

            <div class="lg:col-span-2 bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold">Recent Payments &amp; Receipts</h3>
                    <span class="text-[11px] text-slate-400">{{ $payments->count() }} records</span>
                </div>

                <div class="space-y-2 max-h-72 overflow-y-auto">
                    @forelse ($payments as $pay)
                        <div class="p-3 rounded-xl border border-slate-200 dark:border-neutral-800 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-bold">{{ $symbol }} {{ number_format((float) $pay->amount) }}</div>
                                <div class="text-slate-500 dark:text-neutral-400">{{ $pay->method ?? 'Payment' }} · {{ $pay->created_at?->format('d M Y') }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/15 text-emerald-500">Paid</span>
                                <a href="{{ route('payments.receipt', $pay) }}" target="_blank" class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-neutral-700 font-semibold hover:border-amber-500 hover:text-amber-500">
                                    Receipt
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-500 dark:text-neutral-400 py-6 text-center">No payments recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @elseif ($activeTab === 'issues')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
                <div>
                    <h2 class="text-base font-bold">Raise an Issue / Complaint</h2>
                    <p class="text-xs text-slate-500 dark:text-neutral-400">Report repairs, water/power faults, or complaints directly to management.</p>
                </div>

                <form method="POST" action="{{ route('tenant.issues.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="subject" class="block text-xs font-semibold mb-1">Subject</label>
                        <input id="subject" name="subject" type="text" required placeholder="e.g. Leaking tap or power trip" class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label for="description" class="block text-xs font-semibold mb-1">Details</label>
                        <textarea id="description" name="description" rows="3" required placeholder="Describe what needs attention..." class="w-full rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-950 px-3.5 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold hover:bg-amber-400">
                        Submit Issue
                    </button>
                </form>
            </div>

            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
                <h3 class="text-base font-bold">Submitted Issues</h3>
                <div class="space-y-2 max-h-72 overflow-y-auto">
                    @forelse ($issues ?? [] as $issue)
                        <div class="p-3 rounded-xl border border-slate-200 dark:border-neutral-800 space-y-2">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="text-sm font-semibold">{{ $issue->subject }}</div>
                                    <div class="text-xs text-slate-500 dark:text-neutral-400">{{ $issue->description }}</div>
                                </div>
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-neutral-800 shrink-0">{{ str_replace('_', ' ', $issue->status) }}</span>
                            </div>
                            @if ($issue->landlord_reply)
                                <div class="text-xs rounded-lg bg-amber-500/10 border border-amber-500/30 px-3 py-2 text-amber-400">
                                    <span class="font-semibold">Management reply:</span> {{ $issue->landlord_reply }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-xs text-slate-500 dark:text-neutral-400 py-6 text-center">No issues submitted yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold">Unit Summary</h2>
                    <a href="{{ route('tenant.portal', ['tab' => 'pay']) }}" class="px-3 py-1 rounded-xl bg-amber-500 text-neutral-950 text-xs font-semibold hover:bg-amber-400">
                        Pay Now
                    </a>
                </div>
                <div class="space-y-2 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-neutral-950 border border-slate-200 dark:border-neutral-800">
                        <div class="text-slate-500 dark:text-neutral-400">Property &amp; Unit</div>
                        <div class="font-bold text-sm mt-0.5">{{ $assignment?->unit ? ($assignment->unit->property?->name . ' — ' . $assignment->unit->unit_number) : 'Not assigned' }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-neutral-950 border border-slate-200 dark:border-neutral-800">
                        <div class="text-slate-500 dark:text-neutral-400">Monthly Rent</div>
                        <div class="font-bold text-sm mt-0.5">{{ $symbol }} {{ number_format((float) ($assignment?->unit?->rent_amount ?? 0)) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-neutral-950 border border-slate-200 dark:border-neutral-800">
                        <div class="text-slate-500 dark:text-neutral-400">Move-in Date</div>
                        <div class="font-bold text-sm mt-0.5">{{ $assignment?->start_date ? \Carbon\Carbon::parse($assignment->start_date)->format('d M Y') : ($assignment?->created_at?->format('d M Y') ?? '—') }}</div>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold">Utility Bills</h2>
                    <span class="text-[11px] text-slate-400">{{ $utilityBills->count() }} bills</span>
                </div>
                <div class="space-y-2 max-h-52 overflow-y-auto">
                    @forelse ($utilityBills as $bill)
                        <div class="p-3 rounded-xl border border-slate-200 dark:border-neutral-800 flex items-center justify-between text-xs">
                            <div>
                                <div class="font-semibold">{{ ucfirst($bill->type ?? 'Utility') }}</div>
                                <div class="text-slate-500 dark:text-neutral-400">{{ $bill->billing_month ?? $bill->created_at?->format('M Y') }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold">{{ $symbol }} {{ number_format((float) $bill->amount) }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $bill->is_paid ? 'bg-emerald-500/15 text-emerald-500' : 'bg-amber-500/15 text-amber-500' }}">
                                    {{ $bill->is_paid ? 'Paid' : 'Unpaid' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-500 dark:text-neutral-400 py-6 text-center">No utility bills yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold">Landlord Notices</h2>
                    <span class="text-[11px] text-slate-400">{{ ($notices ?? collect())->count() }} notices</span>
                </div>
                <div class="space-y-2 max-h-52 overflow-y-auto">
                    @forelse ($notices ?? [] as $notice)
                        <div class="p-3 rounded-xl border border-slate-200 dark:border-neutral-800 text-xs space-y-1">
                            <div class="font-bold">{{ $notice->title ?? 'Notice' }}</div>
                            <div class="text-slate-500 dark:text-neutral-400 line-clamp-2">{{ $notice->body ?? $notice->content ?? '' }}</div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-500 dark:text-neutral-400 py-6 text-center">No notices posted yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>

<script>
    function pickTenantMethod(method) {
        const input = document.getElementById('method');
        if (input) input.value = method;
        document.querySelectorAll('[data-tenant-pay]').forEach((el) => {
            const active = el.getAttribute('data-tenant-pay') === method;
            el.className = active
                ? 'text-left p-3 rounded-xl border-2 border-amber-500 bg-amber-500/15 transition-all'
                : 'text-left p-3 rounded-xl border border-neutral-700 bg-neutral-950/60 hover:border-neutral-500 transition-all';
            const title = el.querySelector('div:first-child');
            if (title) {
                title.className = active ? 'text-xs font-bold text-amber-400' : 'text-xs font-bold text-white';
            }
        });
    }

    function setPayAmount(val) {
        const input = document.getElementById('amount');
        if (input) input.value = val;
    }
</script>
@endsection