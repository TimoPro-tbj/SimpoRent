<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\StaffMember;
use App\Models\TenantAssignment;
use App\Models\TenantIssue;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantIssueController extends Controller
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
        $statusFilter = $request->query('status', 'all');

        $query = TenantIssue::where(function ($q) use ($ownerId, $propertyIds) {
            $q->where('owner_id', $ownerId)
                ->orWhereHas('unit', fn ($u) => $u->whereIn('property_id', $propertyIds));
        })->with(['tenant', 'unit.property'])->latest();

        if (in_array($statusFilter, ['open', 'in_progress', 'resolved'], true)) {
            $query->where('status', $statusFilter);
        }

        $issues = $query->get();

        $allCounts = TenantIssue::where(function ($q) use ($ownerId, $propertyIds) {
            $q->where('owner_id', $ownerId)
                ->orWhereHas('unit', fn ($u) => $u->whereIn('property_id', $propertyIds));
        })->get();

        return view('issues.index', [
            'issues' => $issues,
            'statusFilter' => $statusFilter,
            'openCount' => $allCounts->where('status', 'open')->count(),
            'inProgressCount' => $allCounts->where('status', 'in_progress')->count(),
            'resolvedCount' => $allCounts->where('status', 'resolved')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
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
            ->first();

        $unit = $assignment?->unit;
        $ownerId = $unit?->property?->user_id;

        TenantIssue::create([
            'user_id' => $authUser->id,
            'unit_id' => $unit?->id,
            'owner_id' => $ownerId,
            'subject' => trim($validated['subject']),
            'description' => trim($validated['description']),
            'status' => 'open',
        ]);

        (new AuditLog())->record(
            'Submitted tenant issue',
            $validated['subject'] . ($unit ? " (Unit {$unit->unit_number})" : ''),
            null,
            ['user_id' => $authUser->id, 'unit_id' => $unit?->id],
            $ownerId
        );

        return back()->with('status', 'Issue submitted to management.');
    }

    public function updateStatus(Request $request, TenantIssue $issue): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved'],
            'landlord_reply' => ['nullable', 'string', 'max:2000'],
        ]);

        $before = [
            'status' => $issue->status,
            'landlord_reply' => $issue->landlord_reply,
        ];

        $issue->update([
            'status' => $validated['status'],
            'landlord_reply' => isset($validated['landlord_reply']) && trim($validated['landlord_reply']) !== ''
                ? trim($validated['landlord_reply'])
                : $issue->landlord_reply,
        ]);

        (new AuditLog())->record(
            'Updated tenant issue',
            "{$issue->subject} -> {$validated['status']}",
            $before,
            ['status' => $validated['status'], 'landlord_reply' => $issue->landlord_reply],
            $issue->owner_id ?? $this->resolveOwnerId($request)
        );

        return back()->with('status', 'Issue updated and tenant notified.');
    }
}