<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    protected $fillable = [
        'user_id',
        'tenant_assignment_id',
        'reference',
        'notice_type',
        'notice_date',
        'rent_unpaid_since',
        'daily_accrues_from',
        'status',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'notice_date' => 'date',
            'rent_unpaid_since' => 'date',
            'daily_accrues_from' => 'date',
            'issued_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(TenantAssignment::class, 'tenant_assignment_id');
    }
}