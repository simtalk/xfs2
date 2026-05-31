<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskLog extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'task_id',
        'level',
        'message',
        'log_time',
    ];

    protected $casts = [
        'log_time' => 'datetime',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class, 'task_id', 'task_id');
    }

    public function info(string $message): static
    {
        return $this->create(['level' => 'info', 'message' => $message]);
    }

    public function warning(string $message): static
    {
        return $this->create(['level' => 'warning', 'message' => $message]);
    }

    public function error(string $message): static
    {
        return $this->create(['level' => 'error', 'message' => $message]);
    }
}