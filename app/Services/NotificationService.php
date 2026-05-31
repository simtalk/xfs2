<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\MonitorEntry;
use App\Models\Aweme;
use Illuminate\Support\Facades\Http;

class NotificationService
{
    /**
     * 发送新作品通知
     */
    public function notifyNewAweme(MonitorEntry $entry, Aweme $aweme): bool
    {
        if (!$entry->notify_enabled) {
            return false;
        }

        $channels = $entry->notify_channels ?? ['web'];
        $title = "📢 {$entry->nickname} 发布新笔记";
        $content = "标题: {$aweme->title}\n点赞: {$aweme->liked_count} | 评论: {$aweme->comment_count}";

        return $this->sendNotification($channels, $title, $content, [
            'type' => 'new_aweme',
            'user_id' => $entry->user_id,
            'aweme_id' => $aweme->aweme_id,
        ]);
    }

    /**
     * 发送关键词匹配通知
     */
    public function notifyKeywordMatch(string $keyword, Aweme $aweme): bool
    {
        $channels = ['web'];
        $title = "🔔 关键词匹配: {$keyword}";
        $content = "笔记: {$aweme->title}\n作者: {$aweme->nickname}\n链接: https://www.xiaohongshu.com/explore/{$aweme->aweme_id}";

        return $this->sendNotification($channels, $title, $content, [
            'type' => 'keyword_match',
            'keyword' => $keyword,
            'aweme_id' => $aweme->aweme_id,
        ]);
    }

    /**
     * 发送任务完成通知
     */
    public function notifyTaskComplete(string $taskName, array $stats): bool
    {
        $channels = ['web'];
        $title = "✅ 任务完成: {$taskName}";
        $content = "新增作品: {$stats['new_awemes']} | 新增评论: {$stats['new_comments']}";

        return $this->sendNotification($channels, $title, $content, [
            'type' => 'task_complete',
            'task_name' => $taskName,
        ]);
    }

    /**
     * 发送通知
     */
    private function sendNotification(array $channels, string $title, string $content, array $payload = []): bool
    {
        $success = true;

        foreach ($channels as $channel) {
            $result = match ($channel) {
                'web' => $this->sendWebNotification($title, $content, $payload),
                'email' => $this->sendEmailNotification($title, $content),
                'webhook' => $this->sendWebhookNotification($title, $content, $payload),
                default => false,
            };

            Notification::create([
                'type' => $payload['type'] ?? 'general',
                'channel' => $channel,
                'recipient' => $channel,
                'payload' => array_merge(['title' => $title, 'content' => $content], $payload),
                'status' => $result ? 'sent' : 'failed',
            ]);

            if (!$result) {
                $success = false;
            }
        }

        return $success;
    }

    /**
     * Web通知（存储到数据库，前端轮询）
     */
    private function sendWebNotification(string $title, string $content, array $payload): bool
    {
        // Web通知直接存储，由前端轮询获取
        return true;
    }

    /**
     * 邮件通知
     */
    private function sendEmailNotification(string $title, string $content): bool
    {
        // TODO: 实现邮件发送
        return true;
    }

    /**
     * Webhook通知
     */
    private function sendWebhookNotification(string $title, string $content, array $payload): bool
    {
        $webhookUrl = config('services.webhook.url');
        if (empty($webhookUrl)) {
            return false;
        }

        try {
            $response = Http::post($webhookUrl, [
                'title' => $title,
                'content' => $content,
                'payload' => $payload,
                'timestamp' => now()->toIso8601String(),
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 获取未读通知
     */
    public function getUnreadNotifications(int $limit = 20): array
    {
        return Notification::where('status', 'sent')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }
}