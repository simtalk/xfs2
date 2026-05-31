<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Aweme;
use App\Models\Comment;
use App\Models\Creator;
use App\Models\Task;
use App\Models\MonitorEntry;
use App\Models\Keyword;
use App\Services\CrawlerService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class IndexController extends Controller
{
    private CrawlerService $crawlerService;
    private NotificationService $notificationService;

    public function __construct()
    {
        $this->crawlerService = new CrawlerService();
        $this->notificationService = new NotificationService();
    }

    /**
     * 搜索账号
     */
    public function searchAccounts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'keyword' => 'required|string|min:1|max:50',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $result = $this->crawlerService->searchAccounts($request->keyword, $request->page ?? 1);
        
        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * 获取账号详情
     */
    public function getAccountInfo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $account = Account::where('status', 'active')->first();
        $crawler = new \App\Crawler\Platforms\Xiaohongshu\XiaohongshuCrawler($account);
        $info = $crawler->getAccountInfo($request->user_id);

        return response()->json([
            'success' => empty($info['error']),
            'data' => $info,
        ]);
    }

    /**
     * 获取任务列表
     */
    public function getTasks(Request $request)
    {
        $query = Task::query();

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->crawl_type) {
            $query->where('crawl_type', $request->crawl_type);
        }

        $tasks = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $tasks,
        ]);
    }

    /**
     * 创建任务
     */
    public function createTask(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'task_name' => 'required|string|max:100',
            'crawl_type' => 'required|in:search,detail,creator',
            'parameters' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $params = $request->parameters;
        $validateParams = match ($request->crawl_type) {
            'search' => ['keyword' => 'required|string'],
            'detail' => ['aweme_id' => 'required|string'],
            'creator' => ['user_id' => 'required|string'],
            default => null,
        };

        if ($validateParams) {
            $paramValidator = Validator::make($params, $validateParams);
            if ($paramValidator->fails()) {
                return response()->json(['success' => false, 'message' => $paramValidator->errors()->first()], 422);
            }
        }

        $task = Task::create([
            'task_id' => Str::uuid()->toString(),
            'task_name' => $request->task_name,
            'crawl_type' => $request->crawl_type,
            'parameters' => $params,
            'schedule_type' => $request->schedule_type,
            'schedule_enabled' => $request->schedule_enabled ?? false,
            'schedule_interval_minutes' => $request->schedule_interval_minutes,
            'account_id' => $request->account_id,
        ]);

        return response()->json([
            'success' => true,
            'data' => $task,
        ]);
    }

    /**
     * 执行任务
     */
    public function runTask(Request $request, string $id)
    {
        $task = Task::findOrFail($id);
        
        if ($task->isRunning()) {
            return response()->json(['success' => false, 'message' => '任务正在执行中'], 400);
        }

        // 异步执行任务
        dispatch(function () use ($task) {
            $this->crawlerService->execute($task);
        });

        return response()->json([
            'success' => true,
            'message' => '任务已加入执行队列',
        ]);
    }

    /**
     * 取消任务
     */
    public function cancelTask(string $id)
    {
        $task = Task::findOrFail($id);
        $task->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => '任务已取消',
        ]);
    }

    /**
     * 删除任务
     */
    public function deleteTask(string $id)
    {
        $task = Task::findOrFail($id);
        $task->logs()->delete();
        $task->delete();

        return response()->json([
            'success' => true,
            'message' => '任务已删除',
        ]);
    }

    /**
     * 获取作品列表
     */
    public function getAwemes(Request $request)
    {
        $query = Aweme::query();

        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->keyword) {
            $query->where('source_keyword', 'like', "%{$request->keyword}%");
        }

        if ($request->start_date) {
            $query->where('publish_time', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->where('publish_time', '<=', $request->end_date);
        }

        $awemes = $query->with('creator')
            ->orderBy('publish_time', 'desc')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $awemes,
        ]);
    }

    /**
     * 获取评论列表
     */
    public function getComments(Request $request)
    {
        $query = Comment::query();

        if ($request->aweme_id) {
            $query->where('aweme_id', $request->aweme_id);
        }

        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->keyword) {
            $query->where('content', 'like', "%{$request->keyword}%");
        }

        $comments = $query->with('aweme')
            ->orderBy('create_time', 'desc')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $comments,
        ]);
    }

    /**
     * 获取创作者列表
     */
    public function getCreators(Request $request)
    {
        $query = Creator::query();

        if ($request->keyword) {
            $query->where('nickname', 'like', "%{$request->keyword}%");
        }

        if ($request->is_verified !== null) {
            $query->where('is_verified', $request->is_verified);
        }

        $creators = $query->orderBy('followers_count', 'desc')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $creators,
        ]);
    }

    /**
     * 导出数据
     */
    public function exportData(Request $request)
    {
        $type = $request->get('type', 'awemes');
        $ids = $request->get('ids', []);

        $data = match ($type) {
            'awemes' => Aweme::when(!empty($ids), fn($q) => $q->whereIn('id', $ids))->get(),
            'comments' => Comment::when(!empty($ids), fn($q) => $q->whereIn('id', $ids))->get(),
            'creators' => Creator::when(!empty($ids), fn($q) => $q->whereIn('id', $ids))->get(),
            default => [],
        };

        $exportData = $data->map(function ($item) {
            return $item->toArray();
        });

        $filename = "{$type}_" . date('Ymd_His') . ".xlsx";
        Excel::download(new \App\Exports\DataExport($exportData->toArray()), $filename);

        return response()->json([
            'success' => true,
            'message' => '导出开始',
        ]);
    }

    /**
     * 获取监控列表
     */
    public function getMonitorEntries(Request $request)
    {
        $entries = MonitorEntry::with('creator')
            ->orderBy('last_check_time', 'desc')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $entries,
        ]);
    }

    /**
     * 添加监控
     */
    public function addMonitorEntry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|string',
            'nickname' => 'required|string',
            'notify_enabled' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $entry = MonitorEntry::updateOrCreate(
            ['user_id' => $request->user_id],
            [
                'nickname' => $request->nickname,
                'avatar' => $request->avatar,
                'notify_enabled' => $request->notify_enabled ?? true,
                'notify_channels' => $request->notify_channels ?? ['web'],
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $entry,
        ]);
    }

    /**
     * 删除监控
     */
    public function deleteMonitorEntry(string $id)
    {
        $entry = MonitorEntry::findOrFail($id);
        $entry->delete();

        return response()->json([
            'success' => true,
            'message' => '已删除监控',
        ]);
    }

    /**
     * 获取关键词列表
     */
    public function getKeywords()
    {
        $keywords = Keyword::orderBy('match_count', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $keywords,
        ]);
    }

    /**
     * 添加关键词
     */
    public function addKeyword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'keyword' => 'required|string|unique:keywords,keyword',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $keyword = Keyword::create([
            'keyword' => $request->keyword,
            'notify_enabled' => $request->notify_enabled ?? true,
            'notify_channels' => $request->notify_channels ?? ['web'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $keyword,
        ]);
    }

    /**
     * 删除关键词
     */
    public function deleteKeyword(string $id)
    {
        $keyword = Keyword::findOrFail($id);
        $keyword->delete();

        return response()->json([
            'success' => true,
            'message' => '关键词已删除',
        ]);
    }

    /**
     * 获取账号列表
     */
    public function getAccounts()
    {
        $accounts = Account::where('platform', 'xiaohongshu')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $accounts,
        ]);
    }

    /**
     * 添加账号
     */
    public function addAccount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'account_id' => 'required|string|unique:accounts,account_id',
            'cookies' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $account = Account::create([
            'account_id' => $request->account_id,
            'cookies' => $request->cookies,
            'nickname' => $request->nickname,
            'uid' => $request->uid,
        ]);

        return response()->json([
            'success' => true,
            'data' => $account,
        ]);
    }

    /**
     * 删除账号
     */
    public function deleteAccount(string $id)
    {
        $account = Account::findOrFail($id);
        $account->delete();

        return response()->json([
            'success' => true,
            'message' => '账号已删除',
        ]);
    }

    /**
     * 获取统计信息
     */
    public function getStats()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'total_awemes' => Aweme::count(),
                'total_comments' => Comment::count(),
                'total_creators' => Creator::count(),
                'total_tasks' => Task::count(),
                'running_tasks' => Task::where('status', 'running')->count(),
                'today_awemes' => Aweme::whereDate('created_at', today())->count(),
            ],
        ]);
    }
}