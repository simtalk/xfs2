<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'task_id',
        'task_name',
        'platform',
        'crawl_type',
        'status',
        'parameters',
        'progress',
        'account_id',
        'start_time',
        'end_time',
        'schedule_type',
        'schedule_enabled',
        'schedule_at',
        'schedule_interval_minutes',
        'schedule_cron',
        'schedule_next_run',
        'runs_count',
        'max_runs',
        'error',
        'stats',
    ];

    protected $casts = [
        'parameters' => 'array',
        'stats' => 'array',
        'schedule_enabled' => 'boolean',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'schedule_at' => 'datetime',
        'schedule_next_run' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(TaskLog::class, 'task_id', 'task_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function canRetry(): bool
    {
        return $this->status === 'failed' && ($this->max_runs === null || $this->runs_count < $this->max_runs);
    }

    public function markAsRunning(): void
    {
        $this->update([
            'status' => 'running',
            'start_time' => now(),
            'runs_count' => $this->runs_count + 1,
        ]);
    }

    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'end_time' => now(),
            'progress' => 100,
        ]);
    }

    public function markAsFailed(string $error): void
    {
        $this->update([
            'status' => 'failed',
            'end_time' => now(),
            'error' => $error,
        ]);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => '待执行',
            'running' => '执行中',
            'completed' => '已完成',
            'failed' => '失败',
            'cancelled' => '已取消',
            default => '未知',
        };
    }

    public function getCrawlTypeLabelAttribute(): string
    {
        return match ($this->crawl_type) {
            'search' => '关键词搜索',
            'detail' => '笔记详情',
            'creator' => '创作者主页',
            default => '未知',
        };
    }
}