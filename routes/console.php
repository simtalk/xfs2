<?php

use Illuminate\Support\Facades\Schedule;

// 定时任务调度
// 每5分钟检查待执行的任务
Schedule::command('crawler:run-scheduled')->everyFiveMinutes();

// 每10分钟检查创作者更新
Schedule::command('crawler:check-updates')->everyTenMinutes();