<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\AdSlot;
use app\common\trait_\ApiResponse;

class AdSlotController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = (int)$this->request->get('page', 1);
        $pageSize = (int)$this->request->get('page_size', $this->request->get('pageSize', 10));
        $keyword = trim((string)$this->request->get('keyword', ''));
        $pageKey = trim((string)$this->request->get('page_key', ''));
        $status = $this->request->get('status');

        $query = AdSlot::withCount(['ads'])->order('sort', 'asc')->order('id', 'desc');

        if ($keyword !== '') {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->whereLike('name', "%{$keyword}%")
                    ->whereOrLike('code', "%{$keyword}%")
                    ->whereOrLike('description', "%{$keyword}%");
            });
        }
        if ($pageKey !== '') {
            $query->where('page_key', $pageKey);
        }
        if ($status !== null && $status !== '') {
            $query->where('status', (int)$status);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $slot = AdSlot::withCount(['ads'])->find($id);
        if (!$slot) {
            return $this->error('广告位不存在', 404);
        }
        return $this->success($slot);
    }

    public function save()
    {
        $data = $this->normalizePayload($this->request->post());
        $validate = new \think\Validate([
            'code' => 'require|max:80|alphaDash|unique:ad_slots,code',
            'name' => 'require|max:120',
            'page_key' => 'require|max:60',
        ]);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $slot = AdSlot::create($data);
        return $this->success($slot, '创建成功');
    }

    public function update($id)
    {
        $slot = AdSlot::find($id);
        if (!$slot) {
            return $this->error('广告位不存在', 404);
        }

        $data = $this->normalizePayload($this->request->put(), false);
        if (isset($data['code'])) {
            $exists = AdSlot::where('code', $data['code'])->where('id', '<>', $id)->find();
            if ($exists) {
                return $this->error('广告位编码已存在');
            }
        }

        $slot->save($data);
        return $this->success($slot, '更新成功');
    }

    public function delete($id)
    {
        $slot = AdSlot::find($id);
        if (!$slot) {
            return $this->error('广告位不存在', 404);
        }
        $slot->delete();
        return $this->success(null, '删除成功');
    }

    private function normalizePayload(array $data, bool $withDefaults = true): array
    {
        $stringFields = ['code', 'name', 'page_key', 'position_key', 'description'];
        $intFields = ['allow_multiple', 'max_items', 'status', 'sort'];

        $normalized = [];
        foreach ($stringFields as $field) {
            if ($withDefaults || array_key_exists($field, $data)) {
                $normalized[$field] = trim((string)($data[$field] ?? ''));
            }
        }
        foreach ($intFields as $field) {
            if ($withDefaults || array_key_exists($field, $data)) {
                $normalized[$field] = ($data[$field] === null || $data[$field] === '') ? 0 : (int)$data[$field];
            }
        }

        if (isset($normalized['max_items'])) {
            $normalized['max_items'] = max(1, (int)$normalized['max_items']);
        }

        return $normalized;
    }
}
