<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\FriendLink;
use app\common\trait_\ApiResponse;

class FriendLinkController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = (int)$this->request->get('page', 1);
        $pageSize = (int)$this->request->get('page_size', 10);
        $keyword = trim((string)$this->request->get('keyword', ''));
        $status = $this->request->get('status');

        $query = FriendLink::order('sort', 'asc')->order('id', 'desc');
        if ($keyword !== '') {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->whereLike('title', "%{$keyword}%")
                    ->whereOrLike('url', "%{$keyword}%")
                    ->whereOrLike('description', "%{$keyword}%");
            });
        }
        if ($status !== null && $status !== '') {
            $query->where('status', (int)$status);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $item = FriendLink::find($id);
        if (!$item) {
            return $this->error('友情链接不存在', 404);
        }
        return $this->success($item);
    }

    public function save()
    {
        $data = $this->normalizePayload($this->request->post());
        $validate = new \think\Validate([
            'title' => 'require|max:120',
            'url' => 'require|max:255',
        ]);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $item = FriendLink::create($data);
        return $this->success($item, '创建成功');
    }

    public function update($id)
    {
        $item = FriendLink::find($id);
        if (!$item) {
            return $this->error('友情链接不存在', 404);
        }

        $data = $this->normalizePayload($this->request->put(), false);
        if (isset($data['title']) && $data['title'] === '') {
            return $this->error('显示名称不能为空');
        }
        if (isset($data['url']) && $data['url'] === '') {
            return $this->error('链接地址不能为空');
        }

        $item->save($data);
        return $this->success($item, '更新成功');
    }

    public function delete($id)
    {
        $item = FriendLink::find($id);
        if (!$item) {
            return $this->error('友情链接不存在', 404);
        }
        $item->delete();
        return $this->success(null, '删除成功');
    }

    private function normalizePayload(array $data, bool $withDefaults = true): array
    {
        $normalized = [];
        foreach (['title', 'url', 'logo', 'description'] as $field) {
            if ($withDefaults || array_key_exists($field, $data)) {
                $normalized[$field] = trim((string)($data[$field] ?? ''));
            }
        }
        foreach (['sort', 'status'] as $field) {
            if ($withDefaults || array_key_exists($field, $data)) {
                $normalized[$field] = ($data[$field] === null || $data[$field] === '') ? 0 : (int)$data[$field];
            }
        }
        return $normalized;
    }
}
