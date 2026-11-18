<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\Category;
use app\common\trait_\ApiResponse;

class CategoryController extends BaseController
{
    use ApiResponse;

    /**
     * 栏目列表
     * GET /api/categories
     */
    public function index()
    {
        $contentType = $this->request->get('content_type');
        $showInNav = $this->request->get('show_in_nav');
        $parentOnly = (int)$this->request->get('parent_only', 0);
        $tree = (int)$this->request->get('tree', 1);

        $query = Category::withCount(['articles', 'tutorials'])
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->order('parent_id', 'asc')
            ->order('nav_sort', 'asc')
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if ($contentType) {
            $query->where('content_type', $contentType);
        }
        if ($showInNav !== null && $showInNav !== '') {
            $query->where('show_in_nav', (int)$showInNav);
        }
        if ($parentOnly) {
            $query->where('parent_id', 0);
        }

        $list = $query->select()->toArray();

        if ($tree) {
            return $this->success($this->buildTree($list));
        }

        return $this->success($list);
    }

    /**
     * 栏目详情
     * GET /api/categories/:id
     */
    public function read($id)
    {
        $category = Category::withCount(['articles', 'tutorials'])
            ->where('id', (int)$id)
            ->find();
        if (!$category || (int)$category->status !== 1) {
            return $this->error('栏目不存在', 404);
        }

        return $this->success($category);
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
