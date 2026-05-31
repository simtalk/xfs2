<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    protected $fillable = [
        'comment_id',
        'aweme_id',
        'user_id',
        'nickname',
        'avatar',
        'content',
        'ip_location',
        'liked_count',
        'sub_comment_count',
        'parent_comment_id',
        'image_list',
        'is_exported',
        'is_crm',
        'create_time',
    ];

    protected $casts = [
        'image_list' => 'array',
        'is_exported' => 'boolean',
        'is_crm' => 'boolean',
        'create_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function aweme(): BelongsTo
    {
        return $this->belongsTo(Aweme::class, 'aweme_id', 'aweme_id');
    }

    public function isReply(): bool
    {
        return !empty($this->parent_comment_id);
    }

    public function getContentPreviewAttribute(): string
    {
        $content = $this->content;
        if (mb_strlen($content) > 50) {
            return mb_substr($content, 0, 50) . '...';
        }
        return $content;
    }
}