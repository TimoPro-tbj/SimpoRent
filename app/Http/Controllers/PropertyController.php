<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\StaffMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PropertyController extends Controller
{
    private function resolveOwnerId(Request $request): int
    {
        $user = $request->user();
        $staffLink = StaffMember::where('user_id', $user->id)->orWhere('email', $user->email)->first();

        return $staffLink ? $staffLink->owner_id : $user->id;
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:255'],
        ], [
            'address.required' => 'The address field is required.',
        ]);

        $ownerId = $this->resolveOwnerId($request);
        $address = trim($validated['address']);
        $location = ! empty($validated['location']) ? trim($validated['location']) : $address;

        $attributes = [
            'user_id' => $ownerId,
            'name' => trim($validated['name']),
        ];

        if (Schema::hasColumn('properties', 'address')) {
            $attributes['address'] = $address;
        }
        if (Schema::hasColumn('properties', 'location')) {
            $attributes['location'] = $location;
        }

        $property = Property::create($attributes);

        (new AuditLog())->record(
            'Created property',
            "{$property->name} ({$address})",
            null,
            ['property_id' => $property->id, 'address' => $address],
            $ownerId
        );

        return back()->with('status', 'Property created successfully.');
    }
}