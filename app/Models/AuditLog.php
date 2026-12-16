<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'owner_id',
        'what',
        'detail',
        'who',
        'before_data',
        'after_data',
    ];

    protected function casts(): array
    {
        return [
            'before_data' => 'array',
            'after_data' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function record(
        string $what,
        ?string $detail = null,
        ?array $before = null,
        ?array $after = null,
        ?int $ownerId = null
    ): self {
        $user = auth()->user();

        return static::create([
            'user_id' => $user?->id,
            'owner_id' => $ownerId ?? $user?->id,
            'what' => $what,
            'detail' => $detail,
            'who' => $user?->name ?? 'System',
            'before_data' => $before,
            'after_data' => $after,
        ]);
    }
}