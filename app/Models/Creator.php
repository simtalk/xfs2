<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Creator extends Model
{
    protected $fillable = [
        'user_id',
        'sec_uid',
        'short_user_id',
        'nickname',
        'avatar',
        'signature',
        'ip_location',
        'gender',
        'follows_count',
        'followers_count',
        'likes_count',
        'videos_count',
        'is_verified',
        'tags',
        'is_exported',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_exported' => 'boolean',
        'tags' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function awemes(): HasMany
    {
        return $this->hasMany(Aweme::class, 'user_id', 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id', 'user_id');
    }

    public function monitorEntries(): HasMany
    {
        return $this->hasMany(MonitorEntry::class, 'user_id', 'user_id');
    }

    public function getFollowersCountFormattedAttribute(): string
    {
        $count = (int) $this->followers_count;
        if ($count >= 100000000) {
            return round($count / 100000000, 1) . '亿';
        }
        if ($count >= 10000) {
            return round($count / 10000, 1) . 'w';
        }
        return (string) $count;
    }
}