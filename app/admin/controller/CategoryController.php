<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\Category;
use app\common\trait_\ApiResponse;

class CategoryController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $contentType = $this->request->get('content_type');
        $tree = (int)$this->request->get('tree', 0);
        $query = Category::withCount(['articles', 'tutorials'])
            ->whereNull('deleted_at')
            ->order('parent_id', 'asc')
            ->order('nav_sort', 'asc')
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if ($contentType) {
            $query->where('content_type', $contentType);
        }

        $list = $query->select()->toArray();

        if ($tree) {
            return $this->success($this->buildTree($list));
        }

        return $this->success($list);
    }

    public function read($id)
    {
        $category = Category::withCount(['articles', 'tutorials'])->find($id);
        if (!$category) {
            return $this->error('栏目不存在', 404);
        }

        return $this->success($category);
    }

    public function save()
    {
        $data = $this->request->post();
        $normalized = $this->normalizePayload($data);

        $rules = [
            'name' => 'require|max:100',
            'slug' => 'require|max:100|unique:categories',
            'content_type' => 'require|in:article,tutorial,link,page',
        ];
        $validate = new \think\Validate($rules);
        if (!$validate->check($normalized)) {
            return $this->error($validate->getError());
        }
        if (($normalized['content_type'] ?? '') === 'link' && empty($normalized['link_url'])) {
            return $this->error('跳转链接类型必须填写跳转地址');
        }

        $category = Category::create($normalized);
        return $this->success($category, '创建成功');
    }

    public function update($id)
    {
        $category = Category::find($id);
        if (!$category) {
            return $this->error('栏目不存在', 404);
        }

        $normalized = $this->normalizePayload($this->request->put(), false);

        if (!empty($normalized['slug'])) {
            $exist = Category::where('slug', $normalized['slug'])
                ->where('id', '<>', $id)
                ->find();
            if ($exist) {
                return $this->error('Slug 已存在');
            }
        }

        if (!empty($normalized['parent_id']) && (int)$normalized['parent_id'] === (int)$id) {
            return $this->error('上级栏目不能选择自己');
        }

        if (!empty($normalized['parent_id'])) {
            $parent = Category::find($normalized['parent_id']);
            if (!$parent) {
                return $this->error('上级栏目不存在');
            }
            if (!empty($normalized['content_type']) && $parent->content_type !== $normalized['content_type']) {
                return $this->error('子栏目类型必须和父栏目保持一致');
            }
            if (empty($normalized['content_type']) && $category->content_type !== $parent->content_type) {
                return $this->error('栏目类型必须和父栏目保持一致');
            }
        }
        $finalContentType = $normalized['content_type'] ?? $category->content_type;
        $finalLinkUrl = array_key_exists('link_url', $normalized) ? $normalized['link_url'] : ($category->link_url ?? '');
        if ($finalContentType === 'link' && empty($finalLinkUrl)) {
            return $this->error('跳转链接类型必须填写跳转地址');
        }

        $category->save($normalized);
        return $this->success($category, '更新成功');
    }

    public function delete($id)
    {
        $category = Category::find($id);
        if (!$category) {
            return $this->error('栏目不存在', 404);
        }

        Category::where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        return $this->success(null, '删除成功');
    }

    private function normalizePayload(array $data, bool $withDefaults = true): array
    {
        $normalized = [];

        if ($withDefaults || array_key_exists('parent_id', $data)) {
            $normalized['parent_id'] = (int)($data['parent_id'] ?? 0);
        }
        if ($withDefaults || array_key_exists('name', $data)) {
            $normalized['name'] = trim((string)($data['name'] ?? ''));
        }
        if ($withDefaults || array_key_exists('slug', $data)) {
            $normalized['slug'] = trim((string)($data['slug'] ?? ''));
        }
        if ($withDefaults || array_key_exists('description', $data)) {
            $normalized['description'] = trim((string)($data['description'] ?? ''));
        }
        if ($withDefaults || array_key_exists('cover', $data)) {
            $normalized['cover'] = trim((string)($data['cover'] ?? ''));
        }
        if ($withDefaults || array_key_exists('sort', $data)) {
            $normalized['sort'] = (int)($data['sort'] ?? 0);
        }
        if ($withDefaults || array_key_exists('status', $data)) {
            $normalized['status'] = (int)($data['status'] ?? 1);
        }
        if ($withDefaults || array_key_exists('content_type', $data)) {
            $contentType = trim((string)($data['content_type'] ?? 'article'));
            $normalized['content_type'] = $contentType === 'page' ? 'link' : $contentType;
        }
        if ($withDefaults || array_key_exists('show_in_nav', $data)) {
            $normalized['show_in_nav'] = (int)($data['show_in_nav'] ?? 0);
        }
        if ($withDefaults || array_key_exists('nav_sort', $data)) {
            $normalized['nav_sort'] = (int)($data['nav_sort'] ?? ($data['sort'] ?? 0));
        }
        if ($withDefaults || array_key_exists('nav_title', $data)) {
            $normalized['nav_title'] = trim((string)($data['nav_title'] ?? ''));
        }
        if ($withDefaults || array_key_exists('link_url', $data)) {
            $normalized['link_url'] = trim((string)($data['link_url'] ?? ''));
        }
        if ($withDefaults || array_key_exists('link_target', $data)) {
            $normalized['link_target'] = trim((string)($data['link_target'] ?? '_self')) ?: '_self';
        }

        return $normalized;
    }

    private function buildTree(array $items, int $parentId = 0): array
    {
        $tree = [];
        foreach ($items as $item) {
            if ((int)$item['parent_id'] === $parentId) {
                $children = $this->buildTree($items, (int)$item['id']);
                if ($children) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }
        return $tree;
    }
}
