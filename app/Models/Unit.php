<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Unit extends Model
{
    protected $fillable = [
        'property_id',
        'unit_number',
        'rent_amount',
        'status',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TenantAssignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(TenantAssignment::class)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'));
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(TenantAssignment::class)->latestOfMany();
    }

    public function utilityBills(): HasMany
    {
        return $this->hasMany(UtilityBill::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}