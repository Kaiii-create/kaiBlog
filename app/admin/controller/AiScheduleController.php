<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\AiSchedule;
use app\common\model\AiScheduleSlot;
use app\common\service\AiSchedulerService;
use app\common\trait_\ApiResponse;

class AiScheduleController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = (int)$this->request->get('page', 1);
        $pageSize = (int)$this->request->get('page_size', $this->request->get('pageSize', 20));
        $keyword = trim((string)$this->request->get('keyword', ''));
        $status = $this->request->get('status', '');

        $query = AiSchedule::with(['category', 'template', 'channel'])->order('id', 'desc');
        if ($keyword !== '') {
            $query->whereLike('name', "%{$keyword}%");
        }
        if ($status !== '' && $status !== null) {
            $query->where('status', (int)$status);
        }

        $res = $this->paginate($query, $page, $pageSize);
        $payload = $res->getData(true);
        if (!empty($payload['data']['list'])) {
            foreach ($payload['data']['list'] as &$item) {
                $item['keyword_ids'] = json_decode($item['keyword_ids'] ?? '[]', true) ?: [];
                $item['topic_pool_ids'] = json_decode($item['topic_pool_ids'] ?? '[]', true) ?: [];
                $item['daily_topic_pick_count'] = (int)($item['daily_topic_pick_count'] ?? 1);
                $item['articles_per_topic'] = (int)($item['articles_per_topic'] ?? 1);
                $item['daily_total_count'] = $item['topic_pool_ids']
                    ? ((int)$item['daily_topic_pick_count'] * (int)$item['articles_per_topic'])
                    : (int)($item['daily_count'] ?? 0);
                $item['today_slot_count'] = AiScheduleSlot::where('schedule_id', $item['id'])
                    ->where('plan_date', date('Y-m-d'))
                    ->count();
            }
        }
        return json($payload);
    }

    public function read($id)
    {
        $item = AiSchedule::with(['category', 'template', 'channel'])->find($id);
        if (!$item) {
            return $this->error('调度计划不存在', 404);
        }
        $data = $item->toArray();
        $data['keyword_ids'] = json_decode($data['keyword_ids'] ?? '[]', true) ?: [];
        $data['topic_pool_ids'] = json_decode($data['topic_pool_ids'] ?? '[]', true) ?: [];
        return $this->success($data);
    }

    public function save()
    {
        $data = $this->normalize($this->request->post());
        $validate = new \think\Validate([
            'name' => 'require|max:100',
            'daily_count' => 'require|number|egt:1|elt:100',
            'daily_topic_pick_count' => 'number|egt:1|elt:100',
            'articles_per_topic' => 'number|egt:1|elt:100',
            'time_start' => 'require',
            'time_end' => 'require',
        ]);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $item = AiSchedule::create($data);
        return $this->success($item, '创建成功');
    }

    public function update($id)
    {
        $item = AiSchedule::find($id);
        if (!$item) {
            return $this->error('调度计划不存在', 404);
        }
        $item->save($this->normalize($this->request->put()));
        return $this->success($item, '更新成功');
    }

    public function delete($id)
    {
        $item = AiSchedule::find($id);
        if (!$item) {
            return $this->error('调度计划不存在', 404);
        }
        AiScheduleSlot::where('schedule_id', $item->id)->delete();
        $item->delete();
        return $this->success(null, '删除成功');
    }

    public function plan($id)
    {
        $item = AiSchedule::find($id);
        if (!$item) {
            return $this->error('调度计划不存在', 404);
        }
        $date = (string)$this->request->post('date', date('Y-m-d'));
        $count = AiSchedulerService::planForDate($item, $date);
        return $this->success(['count' => $count, 'date' => $date], '排期完成');
    }

    public function slots($id)
    {
        $date = (string)$this->request->get('date', date('Y-m-d'));
        $list = AiScheduleSlot::with(['keyword', 'task'])
            ->where('schedule_id', $id)
            ->where('plan_date', $date)
            ->order('publish_at', 'asc')
            ->select();
        return $this->success($list);
    }

    private function normalize(array $data): array
    {
        $data['keyword_ids'] = json_encode(array_values(array_filter(array_map('intval', $data['keyword_ids'] ?? []))), JSON_UNESCAPED_UNICODE);
        $data['topic_pool_ids'] = json_encode(array_values(array_filter(array_map('intval', $data['topic_pool_ids'] ?? []))), JSON_UNESCAPED_UNICODE);
        $data['daily_count'] = (int)($data['daily_count'] ?? 1);
        $data['daily_topic_pick_count'] = (int)($data['daily_topic_pick_count'] ?? 1);
        $data['articles_per_topic'] = (int)($data['articles_per_topic'] ?? 1);
        if (!empty($data['topic_pool_ids']) && $data['topic_pool_ids'] !== '[]') {
            $data['daily_count'] = max(1, $data['daily_topic_pick_count'] * $data['articles_per_topic']);
        }
        $data['min_gap_minutes'] = (int)($data['min_gap_minutes'] ?? 30);
        $data['generate_lead_minutes'] = (int)($data['generate_lead_minutes'] ?? 45);
        $data['auto_publish'] = (int)($data['auto_publish'] ?? 1);
        $data['status'] = (int)($data['status'] ?? 1);
        $data['weekdays'] = implode(',', array_values(array_filter(array_map('intval', $data['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7]))));
        $data['publish_mode'] = $data['publish_mode'] ?? 'random';
        $data['content_type'] = $data['content_type'] ?? 'article';
        foreach (['category_id', 'template_id', 'channel_id'] as $field) {
            $data[$field] = !empty($data[$field]) ? (int)$data[$field] : null;
        }
        foreach (['date_start', 'date_end'] as $field) {
            if (empty($data[$field])) {
                $data[$field] = null;
            }
        }
        foreach (['time_start', 'time_end'] as $field) {
            if (!empty($data[$field]) && strlen($data[$field]) === 5) {
                $data[$field] .= ':00';
            }
        }
        return $data;
    }
}
