<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Property;
use App\Models\StaffMember;
use App\Models\TenantAssignment;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    private function resolveOwnerId(Request $request): int
    {
        $user = $request->user();
        $staffLink = StaffMember::where('user_id', $user->id)->orWhere('email', $user->email)->first();

        return $staffLink ? $staffLink->owner_id : $user->id;
    }

    public function runMonthlyBilling(Request $request): RedirectResponse
    {
        $ownerId = $this->resolveOwnerId($request);
        $currentMonth = now()->format('Y-m');

        $propertyIds = Property::where('user_id', $ownerId)->pluck('id');
        $unitIds = Unit::whereIn('property_id', $propertyIds)->pluck('id');

        $assignments = TenantAssignment::whereIn('unit_id', $unitIds)
            ->with(['unit.utilityBills', 'user'])
            ->get();

        $billedTenantsCount = 0;
        $totalAddedAmount = 0.0;

        foreach ($assignments as $assignment) {
            if ($assignment->last_billed_month === $currentMonth || ! $assignment->unit) {
                continue;
            }

            $rentAmount = (float) ($assignment->unit->rent_amount ?? 0);

            $unpaidUtilities = $assignment->unit->utilityBills
                ? $assignment->unit->utilityBills->where('is_paid', false)
                : collect();

            $utilityTotal = (float) $unpaidUtilities->sum('amount');
            $chargeAmount = $rentAmount + $utilityTotal;

            if ($chargeAmount <= 0) {
                continue;
            }

            $beforeBalance = (float) $assignment->balance;
            $newBalance = $beforeBalance + $chargeAmount;

            $assignment->update([
                'balance' => $newBalance,
                'last_billed_month' => $currentMonth,
            ]);

            $billedTenantsCount++;
            $totalAddedAmount += $chargeAmount;
        }

        if ($billedTenantsCount > 0) {
            (new AuditLog())->record(
                'Ran monthly rent & utility billing',
                "Period {$currentMonth}: billed {$billedTenantsCount} tenant(s), total added " . number_format($totalAddedAmount),
                null,
                [
                    'month' => $currentMonth,
                    'tenants_billed' => $billedTenantsCount,
                    'total_added' => $totalAddedAmount,
                ],
                $ownerId
            );

            return back()->with('status', "Monthly billing for {$currentMonth} applied to {$billedTenantsCount} tenant(s).");
        }

        return back()->with('status', "All eligible tenants are already billed for {$currentMonth}.");
    }

    public function simulatePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'string', 'max:50'],
        ]);

        $assignment = TenantAssignment::where('user_id', $request->user()->id)
            ->with('unit.property')
            ->latest()
            ->firstOrFail();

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
            'Simulated tenant payment',
            'Amount: ' . number_format((float) $validated['amount']) . " ({$validated['method']})",
            ['balance' => $beforeBalance],
            ['balance' => $newBalance],
            $assignment->unit?->property?->user_id
        );

        return back()->with('status', 'Payment completed and balance updated.');
    }
}