<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Setting;
use App\Models\StaffMember;
use App\Models\TenantAssignment;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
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
        $units = Unit::whereIn('property_id', $propertyIds)->with(['property', 'currentAssignment.user'])->orderBy('unit_number')->get();
        $unitIds = $units->pluck('id');

        $payments = Payment::whereIn('unit_id', $unitIds)
            ->with('unit.property')
            ->latest()
            ->get();

        $settings = Setting::pluck('value', 'key');

        return view('payments.index', [
            'units' => $units,
            'payments' => $payments,
            'settings' => $settings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'exists:units,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'string', 'max:50'],
        ]);

        $ownerId = $this->resolveOwnerId($request);
        $unit = Unit::with('property')->findOrFail($validated['unit_id']);

        $payment = Payment::create([
            'unit_id' => $unit->id,
            'amount' => (float) $validated['amount'],
            'method' => trim($validated['method']),
            'status' => 'simulated_paid',
        ]);

        $assignment = TenantAssignment::where('unit_id', $unit->id)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
            ->latest()
            ->first();

        $beforeBalance = $assignment ? (float) $assignment->balance : null;
        $afterBalance = null;

        if ($assignment) {
            $afterBalance = max(0, (float) $assignment->balance - (float) $validated['amount']);
            $assignment->update(['balance' => $afterBalance]);
        }

        (new AuditLog())->record(
            'Recorded payment',
            "Unit {$unit->unit_number} - " . number_format((float) $validated['amount']) . " ({$payment->method})",
            $beforeBalance !== null ? ['balance' => $beforeBalance] : null,
            ['payment_id' => $payment->id, 'balance' => $afterBalance],
            $unit->property?->user_id ?? $ownerId
        );

        return back()->with('status', 'Payment recorded.');
    }

    public function receipt(Request $request, Payment $payment): View
    {
        $payment->load(['unit.property', 'unit.currentAssignment.user']);
        $settings = Setting::pluck('value', 'key');

        return view('payments.receipt', [
            'payment' => $payment,
            'settings' => $settings,
        ]);
    }

    public function destroy(Request $request, Payment $payment): RedirectResponse
    {
        $payment->load('unit.property');
        $ownerId = $payment->unit?->property?->user_id ?? $this->resolveOwnerId($request);
        $amount = (float) $payment->amount;
        $unitId = $payment->unit_id;
        $paymentId = $payment->id;

        $assignment = TenantAssignment::where('unit_id', $unitId)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
            ->latest()
            ->first();

        if ($assignment) {
            $assignment->increment('balance', $amount);
        }

        $payment->delete();

        (new AuditLog())->record(
            'Deleted payment record',
            "Payment #{$paymentId} (" . number_format($amount) . ')',
            ['payment_id' => $paymentId, 'amount' => $amount],
            ['unit_id' => $unitId],
            $ownerId
        );

        return back()->with('status', 'Payment deleted and tenant balance adjusted.');
    }
}