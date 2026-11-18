<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\Tutorial;
use app\common\model\TutorialChapter;
use app\common\trait_\ApiResponse;
use app\common\service\BaiduPushService;

class ChapterController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $tutorialId = $this->request->get('tutorial_id');
        if (!$tutorialId) {
            return $this->error('缺少 tutorial_id');
        }

        $chapters = TutorialChapter::where('tutorial_id', $tutorialId)
            ->order('sort', 'asc')
            ->select();

        return $this->success($this->buildTree($chapters->toArray()));
    }

    public function read($id)
    {
        $chapter = TutorialChapter::find($id);
        if (!$chapter) {
            return $this->error('章节不存在', 404);
        }
        return $this->success($chapter);
    }

    public function save()
    {
        $data = $this->normalizePayload($this->request->post());
        $validate = new \think\Validate([
            'tutorial_id' => 'require',
            'title' => 'require|max:200',
        ]);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $data['baidu_push_at'] = null;
        $chapter = TutorialChapter::create($data);
        $this->syncChapterCount((int)$data['tutorial_id']);
        BaiduPushService::resetTutorial((int)$data['tutorial_id']);

        return $this->success($chapter, '创建成功');
    }

    public function update($id)
    {
        $chapter = TutorialChapter::find($id);
        if (!$chapter) {
            return $this->error('章节不存在', 404);
        }

        $data = $this->normalizePayload($this->request->put(), false);
        $data['baidu_push_at'] = null;
        $chapter->save($data);
        BaiduPushService::resetTutorial((int)$chapter->tutorial_id);
        return $this->success($chapter, '更新成功');
    }

    public function delete($id)
    {
        $chapter = TutorialChapter::find($id);
        if (!$chapter) {
            return $this->error('章节不存在', 404);
        }

        $tutorialId = (int)$chapter->tutorial_id;
        TutorialChapter::where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        $this->syncChapterCount($tutorialId);
        BaiduPushService::resetTutorial($tutorialId);

        return $this->success(null, '删除成功');
    }

    public function sort()
    {
        $data = $this->request->put();
        $sorts = $data['sorts'] ?? $data['list'] ?? [];
        if (empty($sorts)) {
            return $this->error('参数错误');
        }

        foreach ($sorts as $item) {
            TutorialChapter::where('id', $item['id'])->update(['sort' => (int)$item['sort']]);
        }

        return $this->success(null, '排序成功');
    }

    private function syncChapterCount(int $tutorialId): void
    {
        $count = TutorialChapter::where('tutorial_id', $tutorialId)->count();
        Tutorial::where('id', $tutorialId)->update(['chapter_count' => $count]);
    }

    private function normalizePayload(array $data, bool $withDefaults = true): array
    {
        $normalized = [];

        foreach (['title', 'summary', 'content', 'markdown', 'seo_title', 'seo_keywords', 'seo_description'] as $field) {
            if ($withDefaults || array_key_exists($field, $data)) {
                $normalized[$field] = trim((string)($data[$field] ?? ''));
            }
        }

        foreach (['tutorial_id', 'parent_id', 'sort', 'status'] as $field) {
            if ($withDefaults || array_key_exists($field, $data)) {
                $normalized[$field] = ($data[$field] === null || $data[$field] === '') ? 0 : (int)$data[$field];
            }
        }

        $content = trim((string)($normalized['content'] ?? ''));
        if ($content === '' && !empty($normalized['markdown'])) {
            $content = (string)$normalized['markdown'];
            $normalized['content'] = $content;
        }
        if (empty($normalized['markdown']) && $content !== '') {
            $normalized['markdown'] = $content;
        }

        if (empty($normalized['summary'])) {
            $normalized['summary'] = $this->extractPlainText($content, 180);
        }
        if (empty($normalized['seo_title']) && !empty($normalized['title'])) {
            $normalized['seo_title'] = $normalized['title'];
        }
        if (empty($normalized['seo_description'])) {
            $normalized['seo_description'] = $normalized['summary'] ?: $this->extractPlainText($content, 180);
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
