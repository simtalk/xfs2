<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    protected $fillable = [
        'keyword',
        'status',
        'filters',
        'notify_enabled',
        'notify_channels',
        'match_count',
    ];

    protected $casts = [
        'filters' => 'array',
        'notify_enabled' => 'boolean',
        'notify_channels' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function incrementMatchCount(): void
    {
        $this->increment('match_count');
    }
}