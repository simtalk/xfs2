<?php

namespace App\Console\Commands;

use App\Models\Creator;
use App\Models\Aweme;
use App\Services\CrawlerService;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class CheckCreatorUpdates extends Command
{
    protected $signature = 'crawler:check-updates';
    protected $description = '检查创作者更新';

    public function handle(CrawlerService $crawlerService, NotificationService $notificationService): int
    {
        $creators = Creator::whereHas('monitorEntries')->get();
        
        $this->info("检查 {$creators->count()} 个创作者的更新");

        foreach ($creators as $creator) {
            $monitorEntry = $creator->monitorEntries()->first();
            if (!$monitorEntry) continue;

            // 获取最新作品
            $result = $crawlerService->searchAccounts($creator->user_id, 1);
            // 这里需要更详细的实现
            
            $this->info("检查 {$creator->nickname} 的更新");
        }

        return Command::SUCCESS;
    }
}