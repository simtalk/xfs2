<?php

use App\Http\Controllers\Api\IndexController;
use Illuminate\Support\Facades\Route;

// API 路由
Route::prefix('api')->group(function () {
    // 账号管理
    Route::get('/accounts', [IndexController::class, 'getAccounts']);
    Route::post('/accounts', [IndexController::class, 'addAccount']);
    Route::delete('/accounts/{id}', [IndexController::class, 'deleteAccount']);

    // 账号搜索
    Route::get('/search/accounts', [IndexController::class, 'searchAccounts']);
    Route::get('/account/info', [IndexController::class, 'getAccountInfo']);

    // 任务管理
    Route::get('/tasks', [IndexController::class, 'getTasks']);
    Route::post('/tasks', [IndexController::class, 'createTask']);
    Route::post('/tasks/{id}/run', [IndexController::class, 'runTask']);
    Route::put('/tasks/{id}/cancel', [IndexController::class, 'cancelTask']);
    Route::delete('/tasks/{id}', [IndexController::class, 'deleteTask']);

    // 数据中心 - 作品
    Route::get('/data/awemes', [IndexController::class, 'getAwemes']);

    // 数据中心 - 评论
    Route::get('/data/comments', [IndexController::class, 'getComments']);

    // 数据中心 - 创作者
    Route::get('/data/creators', [IndexController::class, 'getCreators']);

    // 导出数据
    Route::get('/data/export', [IndexController::class, 'exportData']);

    // 监控
    Route::get('/monitor', [IndexController::class, 'getMonitorEntries']);
    Route::post('/monitor', [IndexController::class, 'addMonitorEntry']);
    Route::delete('/monitor/{id}', [IndexController::class, 'deleteMonitorEntry']);

    // 关键词
    Route::get('/keywords', [IndexController::class, 'getKeywords']);
    Route::post('/keywords', [IndexController::class, 'addKeyword']);
    Route::delete('/keywords/{id}', [IndexController::class, 'deleteKeyword']);

    // 统计
    Route::get('/stats', [IndexController::class, 'getStats']);
});