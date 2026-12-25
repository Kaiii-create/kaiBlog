<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\AiLog;
use app\common\model\AiTask;
use app\common\service\AiSchedulerService;
use app\common\service\AiTaskService;
use app\common\trait_\ApiResponse;

class AiTaskController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = (int)$this->request->get('page', 1);
        $pageSize = (int)$this->request->get('page_size', $this->request->get('pageSize', 20));
        $status = $this->request->get('status', '');
        $keywordId = $this->request->get('keyword_id');

        $query = AiTask::with(['keyword', 'channel', 'category', 'schedule'])->order('id', 'desc');
        if ($status !== '' && $status !== null) {
            $query->where('status', $status);
        }
        if ($keywordId) {
            $query->where('keyword_id', (int)$keywordId);
        }

        $total = $query->count();
        $rows = $query->page($page, $pageSize)->select();
        $list = [];
        foreach ($rows as $row) {
            $list[] = $this->transformTask($row, false);
        }

        return $this->success([
            'list' => $list,
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_page' => ceil($total / $pageSize),
            ]
        ]);
    }

    public function read($id)
    {
        $task = AiTask::with(['keyword', 'channel', 'category', 'article', 'schedule', 'slot'])->find($id);
        if (!$task) {
            return $this->error('任务不存在', 404);
        }

        return $this->success($this->transformTask($task, true));
    }

    public function run($id)
    {
        $task = AiTask::find($id);
        if (!$task) {
            return $this->error('任务不存在', 404);
        }
        $canRun = in_array($task->status, ['pending', 'failed', 'dead'], true);
        if ($task->status === 'generating') {
            $updatedAt = $task->updated_at ? strtotime((string)$task->updated_at) : 0;
            $canRun = $updatedAt > 0 && $updatedAt <= time() - 10 * 60;
        }
        if (!$canRun) {
            return $this->error('任务正在执行，请勿重复点击');
        }

        // 后台操作只负责入队，不在 HTTP 请求中同步等待 AI 接口。
        // 实际生成由每分钟执行的 ai:scheduler 完成，避免占满 PHP-FPM 请求。
        $task->status = 'pending';
        $task->error_msg = null;
        $task->retry_count = 0;
        $task->scheduled_at = date('Y-m-d H:i:s');
        $task->generate_at = date('Y-m-d H:i:s');
        $task->save();

        return $this->success([
            'task_id' => $task->id,
            'status' => 'pending',
        ], '任务已加入生成队列，请稍后查看结果');
    }

    public function consume()
    {
        $created = AiSchedulerService::createDueTasks();
        $batch = (int)$this->request->post('batch', 5);
        $tasks = AiTask::getPending($batch);
        $results = [];

        foreach ($tasks as $task) {
            try {
                $results[] = AiTaskService::executeTask($task);
            } catch (\Exception $e) {
                $results[] = [
                    'task_id' => $task->id,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $this->success([
            'created_from_slots' => $created,
            'results' => $results,
        ], '批量执行完成');
    }

    public function publish($id)
    {
        $task = AiTask::find($id);
        if (!$task) {
            return $this->error('任务不存在', 404);
        }
        if ($task->status !== 'completed') {
            return $this->error('只能发布已完成的任务');
        }

        try {
            $data = AiTaskService::publishTask($task);
            return $this->success($data, '发布成功');
        } catch (\Exception $e) {
            return $this->error('发布失败: ' . $e->getMessage());
        }
    }

    public function batchPublish()
    {
        $batch = (int)$this->request->post('batch', 3);
        $tasks = AiTask::getReadyToPublish($batch);
        $results = [];

        foreach ($tasks as $task) {
            try {
                $results[] = AiTaskService::publishTask($task);
            } catch (\Exception $e) {
                $results[] = [
                    'task_id' => $task->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $this->success($results, '批量发布完成');
    }

    public function delete($id)
    {
        $task = AiTask::find($id);
        if (!$task) {
            return $this->error('任务不存在', 404);
        }
        $task->delete();
        return $this->success(null, '删除成功');
    }

    public function cleanup()
    {
        $before = $this->request->get('before_date', date('Y-m-d', strtotime('-30 days')));
        $count = AiTask::where('status', 'dead')->where('created_at', '<', $before)->delete();
        return $this->success(['deleted' => $count], '清理完成');
    }

    public function stats()
    {
        $stats = [
            'total' => AiTask::count(),
            'pending' => AiTask::where('status', 'pending')->count(),
            'generating' => AiTask::where('status', 'generating')->count(),
            'completed' => AiTask::where('status', 'completed')->count(),
            'failed' => AiTask::where('status', 'failed')->count(),
            'dead' => AiTask::where('status', 'dead')->count(),
            'published' => AiTask::where('status', 'published')->count(),
            'today_generated' => AiTask::whereDay('completed_at')->count(),
            'today_published' => AiTask::whereDay('published_at')->count(),
            'today_logs' => AiLog::whereDay('created_at')->count(),
        ];
        return $this->success($stats);
    }

    private function transformTask(AiTask $task, bool $withContent = false): array
    {
        $data = $task->toArray();
        $keyword = $task->keyword;

        $data['keyword_display'] = $keyword->keyword ?? '';
        $data['source_topic'] = $keyword->source_topic ?? ($keyword->keyword ?? '');
        $data['topic_pool_id'] = $keyword->topic_pool_id ?? null;
        $data['variant_index'] = (int)($keyword->variant_index ?? 1);
        $data['variant_total'] = (int)($keyword->variant_total ?? 1);
        $data['generated_title'] = $task->title ?: ($keyword->keyword ?? '');
        $data['schedule_name'] = $task->schedule->name ?? '';
        $data['channel_name'] = $task->channel->name ?? '';
        $data['category_name'] = $task->category->name ?? '';
        $data['article_url'] = $task->article_id ? ('/articles/' . $task->article_id) : '';

        if (!$withContent) {
            unset($data['content'], $data['markdown'], $data['prompt']);
        }

        return $data;
    }
}
