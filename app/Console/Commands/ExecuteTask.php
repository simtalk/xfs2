<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Services\CrawlerService;
use Illuminate\Console\Command;

class ExecuteTask extends Command
{
    protected $signature = 'crawler:execute {task_id}';
    protected $description = '执行采集任务';

    public function handle(CrawlerService $crawlerService): int
    {
        $taskId = $this->argument('task_id');
        
        $task = Task::where('task_id', $taskId)->first();
        if (!$task) {
            $this->error("任务不存在: {$taskId}");
            return Command::FAILURE;
        }

        $this->info("开始执行任务: {$task->task_name}");
        
        $result = $crawlerService->execute($task);
        
        if ($result) {
            $this->info("任务执行成功");
            return Command::SUCCESS;
        } else {
            $this->error("任务执行失败");
            return Command::FAILURE;
        }
    }
}