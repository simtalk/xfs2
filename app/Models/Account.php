<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
        'platform',
        'account_id',
        'cookies',
        'nickname',
        'avatar',
        'uid',
        'status',
        'note',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'account_id', 'account_id');
    }

    public function isValid(): bool
    {
        return $this->status === 'active' && !empty($this->cookies);
    }

    public function checkStatus(): bool
    {
        // 实现账号状态检测逻辑
        // 可以通过访问API来验证cookie是否有效
        return true;
    }
}