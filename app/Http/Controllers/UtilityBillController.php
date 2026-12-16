<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\Setting;
use App\Models\StaffMember;
use App\Models\TenantAssignment;
use App\Models\Unit;
use App\Models\UtilityBill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UtilityBillController extends Controller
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

        $bills = UtilityBill::whereIn('unit_id', $unitIds)
            ->with('unit.property')
            ->latest()
            ->get();

        $settings = Setting::pluck('value', 'key');

        return view('utilities.index', [
            'units' => $units,
            'bills' => $bills,
            'settings' => $settings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'exists:units,id'],
            'type' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'billing_month' => ['nullable', 'string', 'max:20'],
            'is_paid' => ['nullable', 'boolean'],
        ]);

        $ownerId = $this->resolveOwnerId($request);
        $unit = Unit::with('property')->findOrFail($validated['unit_id']);
        $isPaid = (bool) ($validated['is_paid'] ?? false);

        $bill = UtilityBill::create([
            'unit_id' => $unit->id,
            'type' => trim($validated['type']),
            'amount' => (float) $validated['amount'],
            'billing_month' => $validated['billing_month'] ?? now()->format('Y-m'),
            'is_paid' => $isPaid,
        ]);

        if (! $isPaid) {
            $assignment = TenantAssignment::where('unit_id', $unit->id)
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
                ->latest()
                ->first();

            if ($assignment) {
                $assignment->increment('balance', (float) $validated['amount']);
            }
        }

        (new AuditLog())->record(
            'Created utility bill',
            "{$bill->type} ({$unit->unit_number}) - " . number_format((float) $bill->amount),
            null,
            ['bill_id' => $bill->id, 'unit_id' => $unit->id, 'amount' => $bill->amount, 'is_paid' => $isPaid],
            $unit->property?->user_id ?? $ownerId
        );

        return back()->with('status', 'Utility bill created.');
    }

    public function togglePaid(Request $request, UtilityBill $bill): RedirectResponse
    {
        $bill->load('unit.property');
        $ownerId = $bill->unit?->property?->user_id ?? $this->resolveOwnerId($request);
        $wasPaid = (bool) $bill->is_paid;
        $nowPaid = ! $wasPaid;

        $bill->update(['is_paid' => $nowPaid]);

        $assignment = TenantAssignment::where('unit_id', $bill->unit_id)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
            ->latest()
            ->first();

        if ($assignment) {
            if (! $wasPaid && $nowPaid) {
                $assignment->update(['balance' => max(0, (float) $assignment->balance - (float) $bill->amount)]);
            } elseif ($wasPaid && ! $nowPaid) {
                $assignment->increment('balance', (float) $bill->amount);
            }
        }

        (new AuditLog())->record(
            'Toggled utility bill status',
            "{$bill->type} #" . $bill->id . ' -> ' . ($nowPaid ? 'paid' : 'unpaid'),
            ['is_paid' => $wasPaid],
            ['is_paid' => $nowPaid],
            $ownerId
        );

        return back()->with('status', 'Utility bill status updated.');
    }
}