<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\StaffMember;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    private function resolveOwnerId(Request $request): int
    {
        $user = $request->user();
        $staffLink = StaffMember::where('user_id', $user->id)->orWhere('email', $user->email)->first();

        return $staffLink ? $staffLink->owner_id : $user->id;
    }

    public function store(Request $request): RedirectResponse
    {
        $ownerId = $this->resolveOwnerId($request);

        if ($request->has('units') && is_array($request->input('units'))) {
            $validated = $request->validate([
                'property_id' => ['required', 'exists:properties,id'],
                'units' => ['required', 'array', 'min:1'],
                'units.*.unit_number' => ['required', 'string', 'max:100'],
                'units.*.rent_amount' => ['required', 'numeric', 'min:0'],
            ]);

            $property = Property::where('id', $validated['property_id'])
                ->where('user_id', $ownerId)
                ->firstOrFail();

            foreach ($validated['units'] as $row) {
                Unit::create([
                    'property_id' => $property->id,
                    'unit_number' => trim($row['unit_number']),
                    'rent_amount' => (int) round((float) $row['rent_amount']),
                    'status' => 'vacant',
                ]);
            }

            $count = count($validated['units']);

            (new AuditLog())->record(
                'Added units to property',
                "{$property->name}: {$count} " . ($count === 1 ? 'unit' : 'units'),
                null,
                ['property_id' => $property->id, 'count' => $count],
                $ownerId
            );

            return redirect()->route('properties.index')->with('status', "{$count} " . ($count === 1 ? 'unit' : 'units') . ' added.');
        }

        $validated = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'unit_number' => ['required', 'string', 'max:100'],
            'rent_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $property = Property::where('id', $validated['property_id'])
            ->where('user_id', $ownerId)
            ->firstOrFail();

        $unit = Unit::create([
            'property_id' => $property->id,
            'unit_number' => trim($validated['unit_number']),
            'rent_amount' => (int) round((float) $validated['rent_amount']),
            'status' => 'vacant',
        ]);

        (new AuditLog())->record(
            'Added unit to property',
            "{$property->name} — {$unit->unit_number}",
            null,
            ['property_id' => $property->id, 'unit_id' => $unit->id],
            $ownerId
        );

        return redirect()->route('properties.index')->with('status', "Unit {$unit->unit_number} added.");
    }
}