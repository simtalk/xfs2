<?php

namespace App\Crawler\Contracts;

interface CrawlerInterface
{
    /**
     * 搜索账号
     */
    public function searchAccounts(string $keyword, int $page = 1): array;

    /**
     * 获取账号详情
     */
    public function getAccountInfo(string $userId): array;

    /**
     * 获取账号作品列表
     */
    public function getAccountAwemes(string $userId, int $page = 1): array;

    /**
     * 获取笔记详情
     */
    public function getAwemeDetail(string $awemeId): array;

    /**
     * 获取笔记评论
     */
    public function getAwemeComments(string $awemeId, int $page = 1): array;

    /**
     * 关键词搜索
     */
    public function searchByKeyword(string $keyword, int $page = 1): array;

    /**
     * 检测登录状态
     */
    public function checkLoginStatus(): bool;
}