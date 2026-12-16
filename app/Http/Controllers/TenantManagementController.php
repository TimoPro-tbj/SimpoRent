<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Setting;
use App\Models\StaffMember;
use App\Models\TenantAssignment;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TenantManagementController extends Controller
{
    private function resolveOwnerId(Request $request): int
    {
        $user = $request->user();
        $staffLink = StaffMember::where('user_id', $user->id)->orWhere('email', $user->email)->first();

        return $staffLink ? $staffLink->owner_id : $user->id;
    }

    public function index(Request $request): View
    {
        $ownerId = $this->resolveOwnerId($request);
        $propertyIds = Property::where('user_id', $ownerId)->pluck('id');
        $units = Unit::whereIn('property_id', $propertyIds)->with('property')->orderBy('unit_number')->get();
        $unitIds = $units->pluck('id');

        $assignments = TenantAssignment::whereIn('unit_id', $unitIds)
            ->with(['user', 'unit.property'])
            ->latest()
            ->get();

        $settings = Setting::pluck('value', 'key');

        return view('tenants.index', [
            'units' => $units,
            'assignments' => $assignments,
            'settings' => $settings,
        ]);
    }

    public function overdueMonth(Request $request): View
    {
        $ownerId = $this->resolveOwnerId($request);
        $propertyIds = Property::where('user_id', $ownerId)->pluck('id');
        $unitIds = Unit::whereIn('property_id', $propertyIds)->pluck('id');

        $assignments = TenantAssignment::whereIn('unit_id', $unitIds)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<=', now()->subMonth()->toDateString())
            ->where('balance', '>', 0)
            ->with(['user', 'unit.property'])
            ->orderBy('start_date')
            ->get();

        $settings = Setting::pluck('value', 'key');

        return view('tenants.overdue-month', [
            'assignments' => $assignments,
            'settings' => $settings,
        ]);
    }

    public function show(Request $request, TenantAssignment $assignment): View
    {
        $assignment->load(['user', 'unit.property', 'unit.utilityBills', 'unit.payments']);
        $settings = Setting::pluck('value', 'key');

        $smsLogs = collect();
        if (class_exists(\App\Models\SmsLog::class) && Schema::hasTable('sms_logs')) {
            $tenantPhone = $assignment->user?->phone;
            $smsLogs = \App\Models\SmsLog::query()
                ->when($tenantPhone, fn ($q) => $q->where('recipient_phone', $tenantPhone))
                ->latest()
                ->get();
        }

        return view('tenants.show', [
            'assignment' => $assignment,
            'settings' => $settings,
            'smsLogs' => $smsLogs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'unit_id' => ['required', 'exists:units,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'password' => ['nullable', 'string', 'min:4', 'max:255'],
        ]);

        $ownerId = $this->resolveOwnerId($request);
        $unit = Unit::with('property')->findOrFail($validated['unit_id']);

        $email = ! empty($validated['email'])
            ? strtolower(trim($validated['email']))
            : 'tenant_' . Str::lower(Str::random(8)) . '@simporent.local';

        $plainPassword = ! empty($validated['password']) ? $validated['password'] : 'Tenant123';

        $tenantUser = User::where('email', $email)
            ->when(! empty($validated['phone']), fn ($q) => $q->orWhere('phone', trim($validated['phone'])))
            ->first();

        if (! $tenantUser) {
            $tenantUser = User::create([
                'name' => trim($validated['name']),
                'email' => $email,
                'phone' => $validated['phone'] ?? null,
                'role' => 'tenant',
                'password' => Hash::make($plainPassword),
                'must_set_password' => empty($validated['password']),
            ]);
        } else {
            $updateData = [
                'name' => trim($validated['name']),
                'phone' => $validated['phone'] ?? $tenantUser->phone,
                'role' => $tenantUser->role ?: 'tenant',
            ];

            if (! empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
                $updateData['must_set_password'] = false;
            }

            $tenantUser->update($updateData);
        }

        $assignment = TenantAssignment::create([
            'user_id' => $tenantUser->id,
            'unit_id' => $unit->id,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? null,
            'balance' => (float) ($unit->rent_amount ?? 0),
            'status' => 'active',
        ]);

        $unit->update(['status' => 'occupied']);

        (new AuditLog())->record(
            'Assigned tenant to unit',
            "{$tenantUser->name} -> {$unit->unit_number}",
            null,
            ['assignment_id' => $assignment->id, 'unit_id' => $unit->id, 'balance' => $assignment->balance],
            $unit->property?->user_id ?? $ownerId
        );

        return back()->with('status', 'Tenant assigned to unit successfully.');
    }

    public function update(Request $request, TenantAssignment $assignment): RedirectResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'balance' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,ended'],
        ]);

        $before = $assignment->only(['start_date', 'end_date', 'balance', 'status']);
        $assignment->update($validated);

        if ($validated['status'] === 'ended' && $assignment->unit) {
            $assignment->unit->update(['status' => 'vacant']);
        } elseif ($validated['status'] === 'active' && $assignment->unit) {
            $assignment->unit->update(['status' => 'occupied']);
        }

        (new AuditLog())->record(
            'Updated tenant assignment',
            'Assignment #' . $assignment->id,
            $before,
            $assignment->only(['start_date', 'end_date', 'balance', 'status']),
            $assignment->unit?->property?->user_id ?? $this->resolveOwnerId($request)
        );

        return back()->with('status', 'Tenant assignment updated.');
    }

    public function recordPayment(Request $request, TenantAssignment $assignment): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['nullable', 'string', 'max:50'],
        ]);

        $beforeBalance = (float) $assignment->balance;
        $newBalance = max(0, $beforeBalance - (float) $validated['amount']);
        $assignment->update(['balance' => $newBalance]);

        if ($assignment->unit) {
            Payment::create([
                'unit_id' => $assignment->unit->id,
                'amount' => $validated['amount'],
                'method' => $validated['method'] ?? 'Cash',
                'status' => 'simulated_paid',
            ]);
        }

        (new AuditLog())->record(
            'Recorded tenant payment',
            'Amount: ' . number_format((float) $validated['amount']),
            ['balance' => $beforeBalance],
            ['balance' => $newBalance],
            $assignment->unit?->property?->user_id ?? $this->resolveOwnerId($request)
        );

        return back()->with('status', 'Payment recorded and balance updated.');
    }

    public function issueNotice(Request $request, TenantAssignment $assignment): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $assignment->loadMissing(['user', 'unit.property']);
        $tenantName = $assignment->user?->name ?? 'Tenant';
        $unitLabel = ($assignment->unit?->property?->name ?? 'Property') . ' - ' . ($assignment->unit?->unit_number ?? 'Unit');
        $noticeText = ! empty($validated['message'])
            ? trim($validated['message'])
            : 'Unpaid balance reminder for ' . $unitLabel;

        (new AuditLog())->record(
            'Issued overdue balance notice',
            "{$tenantName} ({$unitLabel}): {$noticeText}",
            null,
            [
                'assignment_id' => $assignment->id,
                'balance' => (float) $assignment->balance,
                'message' => $noticeText,
            ],
            $assignment->unit?->property?->user_id ?? $this->resolveOwnerId($request)
        );

        return back()->with('status', "Notice issued to {$tenantName} for {$unitLabel}.");
    }

    public function resetPin(Request $request, TenantAssignment $assignment): RedirectResponse
    {
        if ($assignment->user) {
            $assignment->user->update([
                'password' => Hash::make(Str::random(16)),
                'must_set_password' => true,
            ]);
        }

        return back()->with('status', 'Tenant password setup reset.');
    }

    public function destroy(Request $request, TenantAssignment $assignment): RedirectResponse
    {
        $unit = $assignment->unit;
        $ownerId = $unit?->property?->user_id ?? $this->resolveOwnerId($request);
        $assignmentId = $assignment->id;

        $assignment->delete();

        if ($unit) {
            $unit->update(['status' => 'vacant']);
        }

        (new AuditLog())->record(
            'Removed tenant assignment',
            'Assignment #' . $assignmentId,
            null,
            ['unit_id' => $unit?->id],
            $ownerId
        );

        return back()->with('status', 'Tenant assignment removed and unit set to vacant.');
    }
}
