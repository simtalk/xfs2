<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aweme extends Model
{
    protected $fillable = [
        'aweme_id',
        'user_id',
        'sec_uid',
        'nickname',
        'avatar',
        'title',
        'desc',
        'type',
        'cover_url',
        'video_url',
        'image_list',
        'music_title',
        'music_url',
        'liked_count',
        'comment_count',
        'share_count',
        'collect_count',
        'ip_location',
        'publish_time',
        'source_keyword',
        'is_exported',
        'phone',
    ];

    protected $casts = [
        'image_list' => 'array',
        'publish_time' => 'datetime',
        'is_exported' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class, 'user_id', 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'aweme_id', 'aweme_id');
    }

    public function getLikedCountFormattedAttribute(): string
    {
        $count = (int) $this->liked_count;
        if ($count >= 100000000) {
            return round($count / 100000000, 1) . '亿';
        }
        if ($count >= 10000) {
            return round($count / 10000, 1) . 'w';
        }
        return (string) $count;
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'video' => '视频',
            'image' => '图文',
            'article' => '文章',
            default => '普通',
        };
    }
}