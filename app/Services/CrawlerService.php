<?php

namespace App\Services;

use App\Crawler\Platforms\Xiaohongshu\XiaohongshuCrawler;
use App\Models\Account;
use App\Models\Aweme;
use App\Models\Comment;
use App\Models\Creator;
use App\Models\Keyword;
use App\Models\Task;
use App\Models\TaskLog;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CrawlerService
{
    private XiaohongshuCrawler $crawler;
    private Logger $logger;

    public function __construct()
    {
        $this->logger = app(Logger::class);
    }

    /**
     * 执行爬取任务
     */
    public function execute(Task $task): bool
    {
        $task->markAsRunning();
        $this->logTask($task, 'info', "任务开始执行: {$task->task_name}");

        try {
            $account = $this->getValidAccount($task->account_id);
            $this->crawler = new XiaohongshuCrawler($account);
            
            $params = $task->parameters;
            $stats = ['new_awemes' => 0, 'updated_awemes' => 0, 'new_comments' => 0, 'updated_comments' => 0];

            switch ($task->crawl_type) {
                case 'search':
                    $result = $this->executeSearch($task, $params, $stats);
                    break;
                case 'detail':
                    $result = $this->executeDetail($task, $params, $stats);
                    break;
                case 'creator':
                    $result = $this->executeCreator($task, $params, $stats);
                    break;
                default:
                    throw new \Exception("不支持的爬取类型: {$task->crawl_type}");
            }

            $task->update(['stats' => $stats]);
            $task->markAsCompleted();
            $this->logTask($task, 'info', "任务执行完成: 新增作品{$stats['new_awemes']}条, 新增评论{$stats['new_comments']}条");

            return true;
        } catch (\Exception $e) {
            $task->markAsFailed($e->getMessage());
            $this->logTask($task, 'error', "任务执行失败: " . $e->getMessage());
            return false;
        }
    }

    /**
     * 执行关键词搜索
     */
    private function executeSearch(Task $task, array $params, array &$stats): bool
    {
        $keyword = $params['keyword'] ?? '';
        if (empty($keyword)) {
            throw new \Exception('关键词不能为空');
        }

        $this->logTask($task, 'info', "开始关键词搜索: {$keyword}");
        
        $page = 1;
        $maxPages = $params['max_pages'] ?? 5;
        
        while ($page <= $maxPages) {
            $result = $this->crawler->searchByKeyword($keyword, $page);
            
            if (!empty($result['error'])) {
                $this->logTask($task, 'warning', "第{$page}页搜索失败: {$result['error']}");
                break;
            }

            $items = $result['items'] ?? [];
            $this->logTask($task, 'info', "第{$page}页获取到 {$count} 条作品");
            
            foreach ($items as $item) {
                $awemeData = $this->transformAwemeData($item, $keyword);
                $aweme = $this->saveAweme($awemeData);
                if ($aweme->wasRecentlyCreated) {
                    $stats['new_awemes']++;
                }
            }

            if (empty($result['has_more'])) {
                break;
            }
            
            $page++;
            sleep(rand(2, 5)); // 随机延时，避免请求过快
        }

        return true;
    }

    /**
     * 执行笔记详情爬取
     */
    private function executeDetail(Task $task, array $params, array &$stats): bool
    {
        $awemeId = $params['aweme_id'] ?? '';
        if (empty($awemeId)) {
            throw new \Exception('笔记ID不能为空');
        }

        $this->logTask($task, 'info', "开始获取笔记详情: {$awemeId}");
        
        $detail = $this->crawler->getAwemeDetail($awemeId);
        
        if (!empty($detail['error'])) {
            throw new \Exception("获取笔记详情失败: {$detail['error']}");
        }

        // 保存作品
        $awemeData = $this->transformAwemeDetailData($detail);
        $aweme = $this->saveAweme($awemeData);
        if ($aweme->wasRecentlyCreated) {
            $stats['new_awemes']++;
        }

        // 获取评论
        $this->fetchComments($task, $awemeId, $stats);

        return true;
    }

    /**
     * 执行创作者主页爬取
     */
    private function executeCreator(Task $task, array $params, array &$stats): bool
    {
        $userId = $params['user_id'] ?? '';
        if (empty($userId)) {
            throw new \Exception('用户ID不能为空');
        }

        $this->logTask($task, 'info', "开始获取创作者主页: {$userId}");
        
        // 获取账号信息
        $userInfo = $this->crawler->getAccountInfo($userId);
        if (!empty($userInfo['error'])) {
            throw new \Exception("获取账号信息失败: {$userInfo['error']}");
        }
        
        $creatorData = $this->transformCreatorData($userInfo);
        $creator = $this->saveCreator($creatorData);

        // 获取作品列表
        $page = 1;
        $maxPages = $params['max_pages'] ?? 10;
        
        while ($page <= $maxPages) {
            $result = $this->crawler->getAccountAwemes($userId, $page);
            
            if (!empty($result['error'])) {
                $this->logTask($task, 'warning', "第{$page}页获取失败: {$result['error']}");
                break;
            }

            $items = $result['items'] ?? [];
            $this->logTask($task, 'info', "第{$page}页获取到 {$count} 条作品");
            
            foreach ($items as $item) {
                $awemeData = $this->transformAwemeData($item, '');
                $awemeData['user_id'] = $userId;
                $aweme = $this->saveAweme($awemeData);
                if ($aweme->wasRecentlyCreated) {
                    $stats['new_awemes']++;
                }
                
                // 获取每条作品的评论
                if (!empty($item['aweme_id'])) {
                    $this->fetchComments($task, $item['aweme_id'], $stats);
                }
            }

            if (empty($result['has_more'])) {
                break;
            }
            
            $page++;
            sleep(rand(3, 6));
        }

        return true;
    }

    /**
     * 获取评论
     */
    private function fetchComments(Task $task, string $awemeId, array &$stats): void
    {
        $page = 1;
        $maxPages = 10;
        
        while ($page <= $maxPages) {
            $result = $this->crawler->getAwemeComments($awemeId, $page);
            
            if (!empty($result['error'])) {
                break;
            }

            foreach ($result['items'] ?? [] as $commentData) {
                $comment = $this->saveComment($commentData, $awemeId);
                if ($comment->wasRecentlyCreated) {
                    $stats['new_comments']++;
                }
            }

            if (empty($result['has_more'])) {
                break;
            }
            
            $page++;
            sleep(rand(1, 3));
        }
    }

    /**
     * 搜索账号
     */
    public function searchAccounts(string $keyword, int $page = 1): array
    {
        $account = $this->getValidAccount();
        $crawler = new XiaohongshuCrawler($account);
        return $crawler->searchAccounts($keyword, $page);
    }

    /**
     * 获取有效账号
     */
    private function getValidAccount(?string $accountId = null): ?Account
    {
        $query = Account::where('platform', 'xiaohongshu')
            ->where('status', 'active');
        
        if ($accountId) {
            $query->where('account_id', $accountId);
        }
        
        return $query->first();
    }

    /**
     * 保存作品
     */
    private function saveAweme(array $data): Aweme
    {
        return Aweme::updateOrCreate(
            ['aweme_id' => $data['aweme_id']],
            $data
        );
    }

    /**
     * 保存创作者
     */
    private function saveCreator(array $data): Creator
    {
        return Creator::updateOrCreate(
            ['user_id' => $data['user_id']],
            $data
        );
    }

    /**
     * 保存评论
     */
    private function saveComment(array $data, string $awemeId): Comment
    {
        $commentId = $data['comment_id'] ?? '';
        if (empty($commentId)) {
            $commentId = Str::random(20);
        }
        
        $userData = $data['user'] ?? [];
        
        return Comment::updateOrCreate(
            ['comment_id' => $commentId],
            [
                'aweme_id' => $awemeId,
                'user_id' => $userData['user_id'] ?? '',
                'nickname' => $userData['nickname'] ?? '',
                'avatar' => $userData['avatar'] ?? '',
                'content' => $data['content'] ?? '',
                'ip_location' => $data['ip_location'] ?? '',
                'liked_count' => $data['liked_count'] ?? '0',
                'sub_comment_count' => $data['sub_comment_count'] ?? '0',
                'parent_comment_id' => $data['parent_comment_id'] ?? null,
                'image_list' => json_encode($data['image_list'] ?? []),
                'create_time' => isset($data['create_time']) ? Carbon::createFromTimestamp($data['create_time']) : null,
            ]
        );
    }

    /**
     * 转换作品数据
     */
    private function transformAwemeData(array $item, string $sourceKeyword): array
    {
        $user = $item['user'] ?? [];
        
        return [
            'aweme_id' => $item['aweme_id'] ?? '',
            'user_id' => $user['user_id'] ?? '',
            'sec_uid' => $user['sec_uid'] ?? '',
            'nickname' => $user['nickname'] ?? '',
            'avatar' => $user['avatar'] ?? '',
            'title' => $item['title'] ?? '',
            'desc' => $item['desc'] ?? '',
            'type' => $item['type'] ?? 'normal',
            'cover_url' => $item['cover_url'] ?? '',
            'video_url' => $item['video_url'] ?? '',
            'image_list' => json_encode($item['image_list'] ?? []),
            'liked_count' => $item['liked_count'] ?? '0',
            'comment_count' => $item['comment_count'] ?? '0',
            'share_count' => $item['share_count'] ?? '0',
            'collect_count' => $item['collect_count'] ?? '0',
            'ip_location' => $item['ip_location'] ?? '',
            'publish_time' => isset($item['time']) ? Carbon::createFromTimestamp($item['time']) : null,
            'source_keyword' => $sourceKeyword,
        ];
    }

    /**
     * 转换作品详情数据
     */
    private function transformAwemeDetailData(array $detail): array
    {
        $user = $detail['user'] ?? [];
        
        return [
            'aweme_id' => $detail['aweme_id'] ?? '',
            'user_id' => $user['user_id'] ?? '',
            'sec_uid' => $user['sec_uid'] ?? '',
            'nickname' => $user['nickname'] ?? '',
            'avatar' => $user['avatar'] ?? '',
            'title' => $detail['title'] ?? '',
            'desc' => $detail['desc'] ?? '',
            'type' => $detail['type'] ?? 'normal',
            'cover_url' => $detail['cover_url'] ?? '',
            'video_url' => $detail['video_url'] ?? '',
            'image_list' => json_encode($detail['image_list'] ?? []),
            'liked_count' => $detail['interact_info']['liked_count'] ?? '0',
            'comment_count' => $detail['interact_info']['comment_count'] ?? '0',
            'share_count' => $detail['interact_info']['share_count'] ?? '0',
            'collect_count' => $detail['interact_info']['collect_count'] ?? '0',
            'ip_location' => $detail['ip_location'] ?? '',
            'publish_time' => isset($detail['time']) ? Carbon::createFromTimestamp($detail['time']) : null,
        ];
    }

    /**
     * 转换创作者数据
     */
    private function transformCreatorData(array $userInfo): array
    {
        return [
            'user_id' => $userInfo['user_id'] ?? '',
            'sec_uid' => $userInfo['sec_uid'] ?? '',
            'short_user_id' => $userInfo['red_id'] ?? '',
            'nickname' => $userInfo['nickname'] ?? '',
            'avatar' => $userInfo['avatar'] ?? '',
            'signature' => $userInfo['desc'] ?? '',
            'ip_location' => $userInfo['ip_location'] ?? '',
            'gender' => $userInfo['gender'] === 1 ? 'female' : ($userInfo['gender'] === 2 ? 'male' : 'unknown'),
            'follows_count' => $userInfo['follows_count'] ?? '0',
            'followers_count' => $userInfo['followers_count'] ?? '0',
            'likes_count' => $userInfo['liked_count'] ?? '0',
            'is_verified' => $userInfo['is_verified'] ?? false,
            'tags' => json_encode($userInfo['tags'] ?? []),
        ];
    }

    /**
     * 记录任务日志
     */
    private function logTask(Task $task, string $level, string $message): void
    {
        TaskLog::create([
            'task_id' => $task->task_id,
            'level' => $level,
            'message' => $message,
            'log_time' => now(),
        ]);
        $this->logger->$level("[Task:{$task->task_id}] {$message}");
    }
}