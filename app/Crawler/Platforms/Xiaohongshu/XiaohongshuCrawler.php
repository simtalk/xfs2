<?php

namespace App\Crawler\Platforms\Xiaohongshu;

use App\Crawler\Contracts\CrawlerInterface;
use App\Models\Account;
use App\Services\Logger;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class XiaohongshuCrawler implements CrawlerInterface
{
    private string $baseUrl = 'https://edith.xiaohongshu.com';
    private string $webUrl = 'https://www.xiaohongshu.com';
    private ?Account $account = null;
    private array $headers = [];
    private Logger $logger;

    public function __construct(?Account $account = null)
    {
        $this->account = $account;
        $this->logger = app(Logger::class);
        $this->initHeaders();
    }

    private function initHeaders(): void
    {
        $this->headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept' => 'application/json, text/plain, */*',
            'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
            'Accept-Encoding' => 'gzip, deflate, br',
            'Origin' => $this->webUrl,
            'Referer' => $this->webUrl,
        ];

        if ($this->account && $this->account->cookies) {
            $this->headers['Cookie'] = $this->account->cookies;
        }
    }

    /**
     * 检查登录状态
     */
    public function checkLoginStatus(): bool
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->timeout(10)
                ->get("{$this->webUrl}/api/sns/v1/user/selfinfo");

            if ($response->successful()) {
                $data = $response->json();
                return isset($data['success']) && $data['success'] === true;
            }
            return false;
        } catch (\Exception $e) {
            $this->logger->error('检查登录状态失败: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 搜索账号
     */
    public function searchAccounts(string $keyword, int $page = 1): array
    {
        try {
            $cursor = ($page - 1) * 20;
            
            $response = Http::withHeaders($this->headers)
                ->timeout(30)
                ->post("{$this->baseUrl}/api/sns/v2/search/assistant", [
                    'keyword' => $keyword,
                    'page' => $page,
                    'page_size' => 20,
                    'search_channel' => 'search_guide',
                    'sort' => 'general',
                    'note_index' => [],
                    'image_formats' => ['jpg', 'webp', 'avif'],
                    'extra_list' => ['user_id', 'nickname', 'avatar', 'desc', 'followers_count'],
                ]);

            if (!$response->successful()) {
                throw new \Exception('搜索请求失败: ' . $response->status());
            }

            $data = $response->json();
            return $this->parseSearchResults($data);
        } catch (\Exception $e) {
            $this->logger->error('搜索账号失败: ' . $e->getMessage());
            return ['items' => [], 'has_more' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * 获取账号详情
     */
    public function getAccountInfo(string $userId): array
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->timeout(30)
                ->get("{$this->baseUrl}/api/sns/v1/user/{$userId}/info", [
                    'source' => 'search',
                ]);

            if (!$response->successful()) {
                throw new \Exception('获取账号信息失败');
            }

            return $this->parseUserInfo($response->json());
        } catch (\Exception $e) {
            $this->logger->error("获取账号 {$userId} 信息失败: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * 获取账号作品列表
     */
    public function getAccountAwemes(string $userId, int $page = 1): array
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->timeout(30)
                ->post("{$this->baseUrl}/api/sns/v1/user/{$userId}/note", [
                    'cursor' => ($page - 1) * 30,
                    'num' => 30,
                    'image_formats' => ['jpg', 'webp', 'avif'],
                ]);

            if (!$response->successful()) {
                throw new \Exception('获取作品列表失败');
            }

            return $this->parseAwemeList($response->json());
        } catch (\Exception $e) {
            $this->logger->error("获取账号 {$userId} 作品失败: " . $e->getMessage());
            return ['items' => [], 'has_more' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * 获取笔记详情
     */
    public function getAwemeDetail(string $awemeId): array
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->timeout(30)
                ->get("{$this->baseUrl}/api/sns/v1/note/{$awemeId}", [
                    'source' => 'web',
                ]);

            if (!$response->successful()) {
                throw new \Exception('获取笔记详情失败');
            }

            return $this->parseAwemeDetail($response->json());
        } catch (\Exception $e) {
            $this->logger->error("获取笔记 {$awemeId} 详情失败: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * 获取笔记评论
     */
    public function getAwemeComments(string $awemeId, int $page = 1): array
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->timeout(30)
                ->post("{$this->baseUrl}/api/sns/v1/comment/page", [
                    'note_id' => $awemeId,
                    'cursor' => ($page - 1) * 20,
                    'top_comments' => true,
                ]);

            if (!$response->successful()) {
                throw new \Exception('获取评论失败');
            }

            return $this->parseCommentList($response->json());
        } catch (\Exception $e) {
            $this->logger->error("获取笔记 {$awemeId} 评论失败: " . $e->getMessage());
            return ['items' => [], 'has_more' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * 关键词搜索
     */
    public function searchByKeyword(string $keyword, int $page = 1): array
    {
        try {
            $cursor = ($page - 1) * 20;
            
            $response = Http::withHeaders($this->headers)
                ->timeout(30)
                ->post("{$this->baseUrl}/api/sns/v3/search/notes", [
                    'keyword' => $keyword,
                    'cursor' => $cursor,
                    'page_size' => 20,
                    'sort' => 'general',
                    'note_index' => [],
                    'image_formats' => ['jpg', 'webp', 'avif'],
                    'ext_flags' => [],
                    'search_id' => $this->generateSearchId(),
                ]);

            if (!$response->successful()) {
                throw new \Exception('关键词搜索失败');
            }

            return $this->parseNoteSearchResults($response->json());
        } catch (\Exception $e) {
            $this->logger->error('关键词搜索失败: ' . $e->getMessage());
            return ['items' => [], 'has_more' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * 解析搜索结果
     */
    private function parseSearchResults(array $data): array
    {
        $items = [];
        
        if (isset($data['data']['items'])) {
            foreach ($data['data']['items'] as $item) {
                $items[] = [
                    'user_id' => $item['user_id'] ?? '',
                    'nickname' => $item['nickname'] ?? '',
                    'avatar' => $item['avatar'] ?? '',
                    'desc' => $item['desc'] ?? '',
                    'followers_count' => $this->formatCount($item['followers_count'] ?? '0'),
                    'is_followed' => $item['is_followed'] ?? false,
                    'type' => $item['type'] ?? 'user',
                ];
            }
        }

        return [
            'items' => $items,
            'has_more' => $data['data']['has_more'] ?? false,
            'cursor' => $data['data']['cursor'] ?? '',
        ];
    }

    /**
     * 解析用户信息
     */
    private function parseUserInfo(array $data): array
    {
        if (isset($data['data']['user'])) {
            $user = $data['data']['user'];
            return [
                'user_id' => $user['user_id'] ?? '',
                'nickname' => $user['nickname'] ?? '',
                'avatar' => $user['avatar'] ?? '',
                'desc' => $user['desc'] ?? '',
                'gender' => $user['gender'] ?? '',
                'follows_count' => $user['follows_count'] ?? 0,
                'followers_count' => $user['followers_count'] ?? 0,
                'liked_count' => $user['liked_count'] ?? 0,
                'red_id' => $user['red_id'] ?? '',
                'ip_location' => $user['ip_location'] ?? '',
                'tags' => $user['tags'] ?? [],
                'is_verified' => $user['is_verified'] ?? false,
            ];
        }
        return [];
    }

    /**
     * 解析作品列表
     */
    private function parseAwemeList(array $data): array
    {
        $items = [];
        
        if (isset($data['data']['notes'])) {
            foreach ($data['data']['notes'] as $note) {
                $items[] = [
                    'aweme_id' => $note['id'] ?? '',
                    'title' => $note['title'] ?? '',
                    'type' => $this->getNoteType($note['type'] ?? 0),
                    'cover_url' => $note['cover'] ?? '',
                    'interact_info' => $note['interact_info'] ?? [],
                    'user' => $note['user'] ?? [],
                ];
            }
        }

        return [
            'items' => $items,
            'has_more' => $data['data']['has_more'] ?? false,
            'cursor' => $data['data']['cursor'] ?? '',
        ];
    }

    /**
     * 解析笔记详情
     */
    private function parseAwemeDetail(array $data): array
    {
        if (isset($data['data']['note'])) {
            $note = $data['data']['note'];
            return [
                'aweme_id' => $note['id'] ?? '',
                'title' => $note['title'] ?? '',
                'desc' => $note['desc'] ?? '',
                'type' => $this->getNoteType($note['type'] ?? 0),
                'cover_url' => $note['cover'] ?? '',
                'image_list' => $note['image_list'] ?? [],
                'video_url' => $note['video'] ?? '',
                'user' => $note['user'] ?? [],
                'interact_info' => $note['interact_info'] ?? [],
                'ip_location' => $note['ip_location'] ?? '',
                'time' => $note['time'] ?? 0,
            ];
        }
        return [];
    }

    /**
     * 解析评论列表
     */
    private function parseCommentList(array $data): array
    {
        $items = [];
        
        if (isset($data['data']['comments'])) {
            foreach ($data['data']['comments'] as $comment) {
                $items[] = [
                    'comment_id' => $comment['id'] ?? '',
                    'content' => $comment['content'] ?? '',
                    'user' => $comment['user'] ?? [],
                    'liked_count' => $comment['liked_count'] ?? '0',
                    'sub_comment_count' => $comment['sub_comment_count'] ?? '0',
                    'create_time' => $comment['create_time'] ?? 0,
                    'ip_location' => $comment['ip_location'] ?? '',
                    'image_list' => $comment['image_list'] ?? [],
                    'sub_comments' => $comment['sub_comments'] ?? [],
                ];
            }
        }

        return [
            'items' => $items,
            'has_more' => $data['data']['has_more'] ?? false,
            'cursor' => $data['data']['cursor'] ?? '',
        ];
    }

    /**
     * 解析笔记搜索结果
     */
    private function parseNoteSearchResults(array $data): array
    {
        $items = [];
        
        if (isset($data['data']['items'])) {
            foreach ($data['data']['items'] as $item) {
                $noteCard = $item['note_card'] ?? [];
                $items[] = [
                    'aweme_id' => $noteCard['id'] ?? '',
                    'title' => $noteCard['title'] ?? '',
                    'type' => $this->getNoteType($noteCard['type'] ?? 0),
                    'cover_url' => $noteCard['cover'] ?? '',
                    'liked_count' => $noteCard['liked_count'] ?? '0',
                    'comment_count' => $noteCard['comment_count'] ?? '0',
                    'collect_count' => $noteCard['collect_count'] ?? '0',
                    'share_count' => $noteCard['share_count'] ?? '0',
                    'user' => $noteCard['user'] ?? [],
                    'ip_location' => $noteCard['ip_location'] ?? '',
                    'time' => $noteCard['time'] ?? 0,
                ];
            }
        }

        return [
            'items' => $items,
            'has_more' => $data['data']['has_more'] ?? false,
            'cursor' => $data['data']['cursor'] ?? '',
        ];
    }

    private function getNoteType(int $type): string
    {
        return match ($type) {
            0 => 'normal',
            1 => 'video',
            2 => 'image',
            3 => 'article',
            default => 'normal',
        };
    }

    private function formatCount(string $count): string
    {
        $num = (int) $count;
        if ($num >= 100000000) {
            return round($num / 100000000, 1) . '亿';
        }
        if ($num >= 10000) {
            return round($num / 10000, 1) . 'w';
        }
        return (string) $num;
    }

    private function generateSearchId(): string
    {
        return sprintf(
            '%08x%04x%04x%04x%012x',
            time(),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffffffffffff)
        );
    }
}