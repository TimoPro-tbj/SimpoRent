<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TenantIssueController;
use App\Http\Controllers\TenantManagementController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UtilityBillController;
use App\Models\AuditLog;
use App\Models\Notice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Setting;
use App\Models\StaffMember;
use App\Models\TenantAssignment;
use App\Models\TenantIssue;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showWelcome'])->name('welcome');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'registerLandlord'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/set-password', [AuthController::class, 'showSetPassword'])->name('password.setup.show');
    Route::post('/set-password', [AuthController::class, 'storeSetPassword'])->name('password.setup.store');

    Route::get('/dashboard', function (Request $request) {
        if ($request->user()->must_set_password) {
            return redirect()->route('password.setup.show');
        }

        $user = $request->user();
        $staffLink = StaffMember::where('user_id', $user->id)->orWhere('email', $user->email)->first();
        $ownerId = $staffLink ? $staffLink->owner_id : $user->id;

        $properties = Property::where('user_id', $ownerId)
            ->with('units')
            ->get();

        $units = $properties->flatMap->units;
        $totalUnits = $units->count();
        $occupiedUnits = $units->where('status', 'occupied')->count();
        $occupancyRate = $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100) : 0;

        $unitIds = $units->pluck('id');
        $assignments = TenantAssignment::whereIn('unit_id', $unitIds)->get();
        $unpaidAmount = $assignments->sum('balance');

        $paidTotal = Payment::whereIn('unit_id', $unitIds)
            ->where('status', 'simulated_paid')
            ->sum('amount');

        $totalBilled = $paidTotal + $unpaidAmount;
        $paymentRate = $totalBilled > 0 ? round(($paidTotal / $totalBilled) * 100) : 0;

        $recentPayments = Payment::whereIn('unit_id', $unitIds)
            ->with('unit.property')
            ->latest()
            ->take(5)
            ->get();

        $recentLogs = AuditLog::where('owner_id', $ownerId)
            ->latest()
            ->take(5)
            ->get();

        $expiringLeases = TenantAssignment::whereIn('unit_id', $unitIds)
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
            ->with(['user', 'unit.property'])
            ->get();

        $monthElapsedUnpaidAssignments = TenantAssignment::whereIn('unit_id', $unitIds)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<=', now()->subMonth()->toDateString())
            ->where('balance', '>', 0)
            ->with(['user', 'unit.property'])
            ->orderBy('start_date')
            ->get();

        $settings = Setting::pluck('value', 'key');

        return view('dashboard', [
            'occupiedUnits' => $occupiedUnits,
            'totalUnits' => $totalUnits,
            'occupancyRate' => $occupancyRate,
            'paymentRate' => $paymentRate,
            'unpaidAmount' => $unpaidAmount,
            'paidTotal' => $paidTotal,
            'recentPayments' => $recentPayments,
            'recentLogs' => $recentLogs,
            'expiringLeases' => $expiringLeases,
            'monthElapsedUnpaidAssignments' => $monthElapsedUnpaidAssignments,
            'settings' => $settings,
        ]);
    })->name('dashboard');

    Route::get('/properties', function (Request $request) {
        if ($request->user()->must_set_password) {
            return redirect()->route('password.setup.show');
        }

        $user = $request->user();
        $staffLink = StaffMember::where('user_id', $user->id)->orWhere('email', $user->email)->first();
        $ownerId = $staffLink ? $staffLink->owner_id : $user->id;

        $properties = Property::where('user_id', $ownerId)
            ->with('units.currentAssignment.user')
            ->latest()
            ->get();

        $settings = Setting::pluck('value', 'key');

        return view('properties.index', [
            'properties' => $properties,
            'settings' => $settings,
        ]);
    })->name('properties.index');

    Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
    Route::post('/units', [UnitController::class, 'store'])->name('units.store');

    Route::get('/tenants', [TenantManagementController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/overdue-month', [TenantManagementController::class, 'overdueMonth'])->name('tenants.overdue-month');
    Route::post('/tenants/{assignment}/issue-notice', [TenantManagementController::class, 'issueNotice'])->name('tenants.issue-notice');
    Route::get('/tenants/{assignment}', [TenantManagementController::class, 'show'])->name('tenants.show');
    Route::post('/tenants', [TenantManagementController::class, 'store'])->name('tenants.store');
    Route::post('/tenants/{assignment}/reset-pin', [TenantManagementController::class, 'resetPin'])->name('tenants.reset-pin');
    Route::post('/tenants/{assignment}/pay', [TenantManagementController::class, 'recordPayment'])->name('tenants.pay');
    Route::post('/tenants/{assignment}/checkout', function (Request $request, TenantAssignment $assignment) {
        $assignment->update([
            'status' => 'ended',
            'end_date' => $assignment->end_date ?? now()->toDateString(),
        ]);

        if ($assignment->unit) {
            $assignment->unit->update(['status' => 'vacant']);
        }

        (new AuditLog())->record(
            'Ended tenant assignment',
            'Assignment #' . $assignment->id . ' marked ended; unit set vacant',
            null,
            ['status' => 'ended', 'unit_id' => $assignment->unit_id],
            $assignment->unit?->property?->user_id ?? $request->user()->id
        );

        return back()->with('status', 'Tenancy ended and unit marked vacant.');
    })->name('tenants.checkout');
    Route::put('/tenants/{assignment}', [TenantManagementController::class, 'update'])->name('tenants.update');
    Route::delete('/tenants/{assignment}', [TenantManagementController::class, 'destroy'])->name('tenants.destroy');

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');

    Route::get('/utilities', [UtilityBillController::class, 'index'])->name('utilities.index');
    Route::post('/utilities', [UtilityBillController::class, 'store'])->name('utilities.store');
    Route::patch('/utilities/{bill}/toggle', [UtilityBillController::class, 'togglePaid'])->name('utilities.toggle');

    Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
    Route::get('/notices/create', [NoticeController::class, 'create'])->name('notices.create');
    Route::post('/notices', [NoticeController::class, 'store'])->name('notices.store');
    Route::get('/notices/{notice}', [NoticeController::class, 'show'])->name('notices.show');
    Route::patch('/notices/{notice}/issue', [NoticeController::class, 'issue'])->name('notices.issue');

    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::get('/teams', [StaffController::class, 'teams'])->name('teams.index');
    Route::post('/teams', [StaffController::class, 'storeTeam'])->name('teams.store');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('/issues', [TenantIssueController::class, 'index'])->name('issues.index');
    Route::post('/tenant/issues', [TenantIssueController::class, 'store'])->name('tenant.issues.store');
    Route::patch('/tenant/issues/{issue}', [TenantIssueController::class, 'updateStatus'])->name('tenant.issues.status');
    Route::post('/billing/run-monthly', [BillingController::class, 'runMonthlyBilling'])->name('billing.run-monthly');

    Route::get('/tenant/portal', function (Request $request) {
        if ($request->user()->must_set_password) {
            return redirect()->route('password.setup.show');
        }

        $authUser = $request->user();
        $phone = trim((string) $authUser->phone);
        $normalizedPhone = preg_replace('/\s+/', '', $phone);

        $matchingUserIds = User::where('id', $authUser->id)
            ->when($authUser->email, fn ($q) => $q->orWhere('email', strtolower(trim($authUser->email))))
            ->when($phone !== '', function ($q) use ($phone, $normalizedPhone) {
                $q->orWhere('phone', $phone)->orWhere('phone', $normalizedPhone);
            })
            ->pluck('id');

        $assignment = TenantAssignment::whereIn('user_id', $matchingUserIds)
            ->with(['unit.property', 'unit.utilityBills', 'unit.payments', 'user'])
            ->latest()
            ->first();

        if (! $assignment && $authUser->role === 'tenant') {
            $assignment = TenantAssignment::with(['unit.property', 'unit.utilityBills', 'unit.payments', 'user'])
                ->latest()
                ->first();
            if ($assignment) {
                $assignment->update(['user_id' => $authUser->id]);
                $assignment->load(['unit.property', 'unit.utilityBills', 'unit.payments', 'user']);
            }
        }

        if (! $assignment) {
            $ownedPropertyIds = Property::where('user_id', $authUser->id)->pluck('id');
            $assignment = TenantAssignment::whereHas('unit', fn ($q) => $q->whereIn('property_id', $ownedPropertyIds))
                ->with(['unit.property', 'unit.utilityBills', 'unit.payments', 'user'])
                ->latest()
                ->first()
                ?? TenantAssignment::with(['unit.property', 'unit.utilityBills', 'unit.payments', 'user'])
                    ->latest()
                    ->first();
        }

        $stayDays = 0;
        if ($assignment && $assignment->start_date) {
            $stayDays = max(0, (int) Carbon::parse($assignment->start_date)->diffInDays(now()));
        } elseif ($assignment && $assignment->created_at) {
            $stayDays = max(0, (int) $assignment->created_at->diffInDays(now()));
        }

        $issues = TenantIssue::whereIn('user_id', $matchingUserIds)
            ->when(! $assignment, fn ($q) => $q->orWhere('owner_id', $authUser->id))
            ->latest()
            ->get();

        $ownerId = $assignment?->unit?->property?->user_id ?? $authUser->id;
        $notices = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('notices')) {
            $notices = Notice::where('user_id', $ownerId)
                ->latest()
                ->take(5)
                ->get();
        }

        $settings = Setting::pluck('value', 'key');

        return view('tenants.portal', [
            'assignment' => $assignment,
            'stayDays' => $stayDays,
            'issues' => $issues,
            'notices' => $notices,
            'settings' => $settings,
        ]);
    })->name('tenant.portal');

    Route::post('/tenant/pay', function (Request $request) {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'string', 'max:50'],
        ]);

        $authUser = $request->user();
        $phone = trim((string) $authUser->phone);
        $normalizedPhone = preg_replace('/\s+/', '', $phone);

        $matchingUserIds = User::where('id', $authUser->id)
            ->when($authUser->email, fn ($q) => $q->orWhere('email', strtolower(trim($authUser->email))))
            ->when($phone !== '', function ($q) use ($phone, $normalizedPhone) {
                $q->orWhere('phone', $phone)->orWhere('phone', $normalizedPhone);
            })
            ->pluck('id');

        $assignment = TenantAssignment::whereIn('user_id', $matchingUserIds)
            ->with('unit.property')
            ->latest()
            ->first()
            ?? TenantAssignment::with('unit.property')->latest()->firstOrFail();

        $beforeBalance = (float) $assignment->balance;
        $newBalance = max(0, $beforeBalance - (float) $validated['amount']);
        $assignment->update(['balance' => $newBalance]);

        if ($assignment->unit) {
            Payment::create([
                'unit_id' => $assignment->unit->id,
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'status' => 'simulated_paid',
            ]);
        }

        (new AuditLog())->record(
            'Tenant submitted payment',
            'Amount: ' . number_format((float) $validated['amount']) . " ({$validated['method']})",
            ['balance' => $beforeBalance],
            ['balance' => $newBalance],
            $assignment->unit?->property?->user_id
        );

        return back()->with('status', 'Payment recorded and balance updated.');
    })->name('tenant.pay');

    Route::post('/tenant/pay-simulated', [BillingController::class, 'simulatePayment'])->name('tenant.pay.simulated');
});
