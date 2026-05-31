<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Services\CrawlerService;
use Illuminate\Console\Command;
use Carbon\Carbon;

class RunScheduledTasks extends Command
{
    protected $signature = 'crawler:run-scheduled';
    protected $description = '运行调度的任务';

    public function handle(CrawlerService $crawlerService): int
    {
        $tasks = Task::where('schedule_enabled', true)
            ->where('status', '!=', 'running')
            ->where(function ($query) {
                $query->whereNull('schedule_next_run')
                    ->orWhere('schedule_next_run', '<=', now());
            })
            ->get();

        $this->info("找到 {$tasks->count()} 个待执行的任务");

        foreach ($tasks as $task) {
            $this->info("执行任务: {$task->task_name}");
            
            dispatch(function () use ($crawlerService, $task) {
                $crawlerService->execute($task);
            });

            // 更新下次执行时间
            if ($task->schedule_type === 'interval') {
                $interval = $task->schedule_interval_minutes ?? 60;
                $task->update([
                    'schedule_next_run' => Carbon::now()->addMinutes($interval)
                ]);
            }
        }

        return Command::SUCCESS;
    }
}