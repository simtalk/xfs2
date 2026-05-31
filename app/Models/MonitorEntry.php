<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitorEntry extends Model
{
    protected $fillable = [
        'user_id',
        'nickname',
        'avatar',
        'last_aweme_id',
        'last_check_time',
        'notify_enabled',
        'notify_channels',
    ];

    protected $casts = [
        'notify_enabled' => 'boolean',
        'notify_channels' => 'array',
        'last_check_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class, 'user_id', 'user_id');
    }

    public function hasNewContent(string $newAwemeId): bool
    {
        return $this->last_aweme_id !== $newAwemeId;
    }

    public function updateLastAweme(string $awemeId): void
    {
        $this->update([
            'last_aweme_id' => $awemeId,
            'last_check_time' => now(),
        ]);
    }
}