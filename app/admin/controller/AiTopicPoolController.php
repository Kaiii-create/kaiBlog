<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\AiTopicPool;
use app\common\trait_\ApiResponse;

class AiTopicPoolController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = (int)$this->request->get('page', 1);
        $pageSize = (int)$this->request->get('page_size', $this->request->get('pageSize', 20));
        $status = $this->request->get('status', '');
        $keyword = trim((string)$this->request->get('keyword', ''));

        $query = AiTopicPool::with(['category'])->order('weight', 'desc')->order('id', 'desc');
        if ($status !== '' && $status !== null) {
            $query->where('status', (int)$status);
        }
        if ($keyword !== '') {
            $query->whereLike('keyword', "%{$keyword}%");
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $item = AiTopicPool::with(['category'])->find($id);
        if (!$item) {
            return $this->error('词库不存在', 404);
        }
        return $this->success($item);
    }

    public function save()
    {
        $data = $this->normalize($this->request->post());
        $validate = new \think\Validate([
            'keyword' => 'require|max:200',
            'weight' => 'number|egt:1|elt:1000',
            'cooldown_days' => 'number|egt:0|elt:365',
        ]);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $item = AiTopicPool::create($data);
        return $this->success($item, '创建成功');
    }

    public function update($id)
    {
        $item = AiTopicPool::find($id);
        if (!$item) {
            return $this->error('词库不存在', 404);
        }

        $item->save($this->normalize($this->request->put()));
        return $this->success($item, '更新成功');
    }

    public function delete($id)
    {
        $item = AiTopicPool::find($id);
        if (!$item) {
            return $this->error('词库不存在', 404);
        }

        $item->delete();
        return $this->success(null, '删除成功');
    }

    private function normalize(array $data): array
    {
        $data['keyword'] = trim((string)($data['keyword'] ?? ''));
        $data['weight'] = max(1, (int)($data['weight'] ?? 1));
        $data['cooldown_days'] = max(0, (int)($data['cooldown_days'] ?? 1));
        $data['status'] = (int)($data['status'] ?? 1);
        $data['category_id'] = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        $data['source'] = trim((string)($data['source'] ?? ''));
        $data['remark'] = trim((string)($data['remark'] ?? ''));
        return $data;
    }
}
