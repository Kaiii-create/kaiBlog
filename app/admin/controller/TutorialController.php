<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\Category;
use app\common\model\Tutorial;
use app\common\model\TutorialUnlockLog;
use app\common\trait_\ApiResponse;
use app\common\service\BaiduPushService;

class TutorialController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);
        $keyword = $this->request->get('keyword');
        $difficulty = $this->request->get('difficulty');
        $status = $this->request->get('status');
        $categoryId = $this->request->get('category_id');
        $accessType = $this->request->get('access_type');
        $commentEnabled = $this->request->get('comment_enabled');

        $query = Tutorial::with(['category'])->withCount('chapters')
            ->order('sort', 'asc')
            ->order('id', 'desc');

        if ($keyword) {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->whereLike('title', "%{$keyword}%")
                    ->whereOrLike('description', "%{$keyword}%")
                    ->whereOrLike('slug', "%{$keyword}%");
            });
        }
        if ($difficulty !== null && $difficulty !== '') {
            $query->where('difficulty', $difficulty);
        }
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($accessType !== null && $accessType !== '') {
            $query->where('access_type', $accessType);
        }
        if ($commentEnabled !== null && $commentEnabled !== '') {
            $query->where('comment_enabled', (int)$commentEnabled);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $tutorial = Tutorial::with(['chapters', 'category'])->find($id);
        if (!$tutorial) {
            return $this->error('教程不存在', 404);
        }
        return $this->success($tutorial);
    }

    public function save()
    {
        $data = $this->normalizePayload($this->request->post());
        $rules = [
            'title' => 'require|max:200',
            'slug' => 'require|max:120',
        ];
        $validate = new \think\Validate($rules);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        if (!$this->checkCategory($data['category_id'])) {
            return $this->error('请选择教程类型栏目');
        }

        $data['admin_id'] = $this->request->admin_id;
        if ((int)$data['status'] === 1 && empty($data['published_at'])) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }
        $data['baidu_push_at'] = null;

        $tutorial = Tutorial::create($data);
        return $this->success($tutorial, '创建成功');
    }

    public function update($id)
    {
        $tutorial = Tutorial::find($id);
        if (!$tutorial) {
            return $this->error('教程不存在', 404);
        }

        $data = $this->normalizePayload($this->request->put(), false);

        if (array_key_exists('category_id', $data) && !$this->checkCategory($data['category_id'])) {
            return $this->error('请选择教程类型栏目');
        }

        if (isset($data['status']) && (int)$data['status'] === 1 && empty($tutorial->published_at)) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }

        $data['baidu_push_at'] = null;
        $tutorial->save($data);
        return $this->success($tutorial, '更新成功');
    }

    public function unlockLogs($id)
    {
        $tutorial = Tutorial::find($id);
        if (!$tutorial) {
            return $this->error('教程不存在', 404);
        }

        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = TutorialUnlockLog::with(['user'])
            ->where('tutorial_id', $id)
            ->where('status', 1)
            ->order('id', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    public function delete($id)
    {
        $tutorial = Tutorial::find($id);
        if (!$tutorial) {
            return $this->error('教程不存在', 404);
        }
        Tutorial::where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        return $this->success(null, '删除成功');
    }

    private function checkCategory($categoryId): bool
    {
        if (!$categoryId) {
            return true;
        }
        $category = Category::find($categoryId);
        return $category && $category->content_type === 'tutorial';
    }

    private function normalizePayload(array $data, bool $withDefaults = true): array
    {
        $normalized = [];
        foreach (['title', 'slug', 'description', 'content', 'markdown', 'cover', 'seo_title', 'seo_keywords', 'seo_description', 'preview_content', 'published_at'] as $field) {
            if ($withDefaults || array_key_exists($field, $data)) {
                $normalized[$field] = trim((string)($data[$field] ?? ''));
            }
        }
        foreach (['difficulty', 'status', 'sort', 'is_recommend', 'category_id', 'points_cost', 'comment_enabled', 'excerpt_auto_generated', 'seo_auto_generated'] as $field) {
            if ($withDefaults || array_key_exists($field, $data)) {
                $normalized[$field] = ($data[$field] === null || $data[$field] === '') ? null : (int)$data[$field];
            }
        }
        if ($withDefaults || array_key_exists('access_type', $data)) {
            $normalized['access_type'] = in_array(($data['access_type'] ?? 'public'), ['public', 'login', 'points'], true)
                ? $data['access_type']
                : 'public';
        }
        if ($withDefaults || array_key_exists('preview_mode', $data)) {
            $normalized['preview_mode'] = in_array(($data['preview_mode'] ?? 'summary'), ['summary', 'auto', 'custom'], true)
                ? $data['preview_mode']
                : 'summary';
        }
        if (($normalized['access_type'] ?? 'public') !== 'points') {
            $normalized['points_cost'] = 0;
        }

        $content = trim((string)($normalized['content'] ?? ($data['content'] ?? '')));
        $description = trim((string)($normalized['description'] ?? ''));
        if ((int)($normalized['excerpt_auto_generated'] ?? 1) === 1 && $description === '') {
            $normalized['description'] = $this->extractPlainText($content, 180);
        }

        $seoDescription = trim((string)($normalized['seo_description'] ?? ''));
        if ((int)($normalized['seo_auto_generated'] ?? 1) === 1 && $seoDescription === '') {
            $normalized['seo_description'] = $normalized['description'] ?: $this->extractPlainText($content, 180);
        }
        if (empty($normalized['seo_title']) && !empty($normalized['title'])) {
            $normalized['seo_title'] = $normalized['title'];
        }
        if (($normalized['preview_mode'] ?? 'summary') === 'auto' && empty($normalized['preview_content'])) {
            $normalized['preview_content'] = $this->extractPlainText($content, 220);
        }
        if (($normalized['preview_mode'] ?? 'summary') === 'summary' && empty($normalized['preview_content'])) {
            $normalized['preview_content'] = $normalized['description'] ?? '';
        }
        return $normalized;
    }

    private function extractPlainText(string $content, int $limit = 180): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($content)));
        if ($plain === '') {
            return '';
        }
        return mb_substr($plain, 0, $limit);
    }
}
