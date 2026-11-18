<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\Ad;
use app\common\model\AdSlot;
use app\common\trait_\ApiResponse;

class AdController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = (int)$this->request->get('page', 1);
        $pageSize = (int)$this->request->get('page_size', $this->request->get('pageSize', 10));
        $keyword = trim((string)$this->request->get('keyword', ''));
        $slotId = $this->request->get('slot_id');
        $status = $this->request->get('status');

        $query = Ad::with(['slot'])->order('sort', 'asc')->order('id', 'desc');

        if ($keyword !== '') {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->whereLike('title', "%{$keyword}%")
                    ->whereOrLike('subtitle', "%{$keyword}%")
                    ->whereOrLike('advertiser_name', "%{$keyword}%");
            });
        }
        if ($slotId !== null && $slotId !== '') {
            $query->where('slot_id', (int)$slotId);
        }
        if ($status !== null && $status !== '') {
            $query->where('status', (int)$status);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $ad = Ad::with(['slot'])->find($id);
        if (!$ad) {
            return $this->error('广告不存在', 404);
        }
        return $this->success($ad);
    }

    public function save()
    {
        $data = $this->normalizePayload($this->request->post());
        $validate = new \think\Validate([
            'slot_id' => 'require|number',
            'title' => 'require|max:160',
            'link_url' => 'max:255',
            'link_target' => 'max:20',
        ]);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }
        if (!AdSlot::find((int)$data['slot_id'])) {
            return $this->error('广告位不存在');
        }

        $ad = Ad::create($data);
        return $this->success($ad, '创建成功');
    }

    public function update($id)
    {
        $ad = Ad::find($id);
        if (!$ad) {
            return $this->error('广告不存在', 404);
        }

        $data = $this->normalizePayload($this->request->put(), false);
        if (isset($data['slot_id']) && !AdSlot::find((int)$data['slot_id'])) {
            return $this->error('广告位不存在');
        }

        $ad->save($data);
        return $this->success($ad, '更新成功');
    }

    public function delete($id)
    {
        $ad = Ad::find($id);
        if (!$ad) {
            return $this->error('广告不存在', 404);
        }
        $ad->delete();
        return $this->success(null, '删除成功');
    }

    private function normalizePayload(array $data, bool $withDefaults = true): array
    {
        $stringFields = [
            'title', 'subtitle', 'description', 'image', 'mobile_image',
            'link_url', 'link_target', 'content', 'advertiser_name', 'advertiser_contact',
            'start_time', 'end_time',
        ];
        $intFields = ['slot_id', 'status', 'sort', 'show_desktop', 'show_mobile'];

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

        foreach (['start_time', 'end_time'] as $field) {
            if (array_key_exists($field, $normalized) && $normalized[$field] === '') {
                $normalized[$field] = null;
            }
        }

        if (($normalized['link_target'] ?? '') === '') {
            $normalized['link_target'] = '_blank';
        }

        return $normalized;
    }
}
