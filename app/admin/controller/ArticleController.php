<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\trait_\ApiResponse;
use app\common\model\Article;
use app\common\model\ArticleTag;
use app\common\model\ArticleUnlockLog;
use app\common\model\Category;
use app\common\model\Tag;
use app\common\service\SlugService;
use app\common\service\BaiduPushService;

class ArticleController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);
        $status = $this->request->get('status');
        $categoryId = $this->request->get('category_id');
        $keyword = $this->request->get('keyword');
        $accessType = $this->request->get('access_type');
        $commentEnabled = $this->request->get('comment_enabled');

        $query = Article::with(['category', 'admin', 'tags']);
        if ($status !== null && $status !== '') $query->where('status', $status);
        if ($categoryId) $query->where('category_id', $categoryId);
        if ($keyword) $query->where('title', 'like', "%{$keyword}%");
        if ($accessType !== null && $accessType !== '') $query->where('access_type', $accessType);
        if ($commentEnabled !== null && $commentEnabled !== '') $query->where('comment_enabled', (int)$commentEnabled);
        $query->order('id', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $article = Article::with(['category', 'tags'])->find($id);
        if (!$article) return $this->error('文章不存在', 404);
        return $this->success($article);
    }

    public function save()
    {
        $data = $this->prepareArticlePayload($this->request->post());
        $rules = ['title' => 'require|max:200', 'content' => 'require'];
        $validate = new \think\Validate($rules);
        if (!$validate->check($data)) return $this->error($validate->getError());

        if (!empty($data['category_id'])) {
            $category = Category::find($data['category_id']);
            if (!$category || $category->content_type !== 'article') {
                return $this->error('请选择文章类型栏目');
            }
        }

        $data['admin_id'] = $this->request->admin_id;
        if (($data['status'] ?? 0) == 1 && empty($data['published_at'])) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }
        $data['baidu_push_at'] = null;

        $article = Article::create($data);

        // 处理标签
        if (!empty($data['tags'])) {
            $this->syncTags($article, $data['tags']);
        }

        return $this->success($article, '创建成功');
    }

    public function update($id)
    {
        $article = Article::find($id);
        if (!$article) return $this->error('文章不存在', 404);

        $data = $this->prepareArticlePayload($this->request->put(), $article);
        if (isset($data['status']) && $data['status'] == 1 && empty($article->published_at)) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }

        $tags = $data['tags'] ?? null;
        unset($data['tags']);

        if (!empty($data['category_id'])) {
            $category = Category::find($data['category_id']);
            if (!$category || $category->content_type !== 'article') {
                return $this->error('请选择文章类型栏目');
            }
        }

        $data['baidu_push_at'] = null;
        $article->save($data);

        if ($tags !== null) {
            $this->syncTags($article, $tags);
        }

        return $this->success($article, '更新成功');
    }

    public function delete($id)
    {
        $article = Article::find($id);
        if (!$article) return $this->error('文章不存在', 404);
        Article::where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        ArticleTag::where('article_id', $id)->delete();
        return $this->success(null, '删除成功');
    }

    public function batchDelete()
    {
        $data = $this->request->delete();
        $ids = $data['ids'] ?? [];
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return $this->error('请选择要删除的文章');
        }

        $existIds = Article::whereIn('id', $ids)->column('id');
        if (empty($existIds)) {
            return $this->error('未找到可删除的文章', 404);
        }

        Article::whereIn('id', $existIds)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        ArticleTag::whereIn('article_id', $existIds)->delete();

        return $this->success([
            'deleted_ids' => array_values($existIds),
            'count' => count($existIds),
        ], '批量删除成功');
    }

    /**
     * 文章解锁记录
     * GET /admin/articles/:id/unlock-logs?page=1&page_size=10
     */
    public function unlockLogs($id)
    {
        $article = Article::find($id);
        if (!$article) return $this->error('文章不存在', 404);

        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = ArticleUnlockLog::with(['user'])
            ->where('article_id', $id)
            ->where('status', 1)
            ->order('id', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    private function syncTags($article, array $tagNames)
    {
        ArticleTag::where('article_id', $article->id)->delete();
        foreach ($tagNames as $tagName) {
            $tag = Tag::where('name', $tagName)->find();
            if (!$tag) {
                $tag = Tag::create(['name' => $tagName, 'slug' => $tagName]);
            }
            ArticleTag::create(['article_id' => $article->id, 'tag_id' => $tag->id]);
            $tag->article_count = ArticleTag::where('tag_id', $tag->id)->count();
            $tag->save();
        }
    }

    private function prepareArticlePayload(array $data, ?Article $article = null): array
    {
        if (array_key_exists('title', $data) || !$article) {
            $title = trim((string)($data['title'] ?? ($article->title ?? '')));
            $data['slug'] = SlugService::uniqueForModel(
                SlugService::makeInitials($title),
                Article::class,
                $article ? (int)$article->id : null
            );
        } elseif ($article && empty($article->slug)) {
            $data['slug'] = SlugService::uniqueForModel(
                SlugService::makeInitials((string)$article->title),
                Article::class,
                (int)$article->id
            );
        }

        $data['access_type'] = in_array(($data['access_type'] ?? 'public'), ['public', 'login', 'points'], true)
            ? $data['access_type']
            : 'public';
        $data['points_cost'] = max(0, (int)($data['points_cost'] ?? 0));
        $data['preview_mode'] = in_array(($data['preview_mode'] ?? 'summary'), ['summary', 'auto', 'custom'], true)
            ? $data['preview_mode']
            : 'summary';
        $data['preview_content'] = trim((string)($data['preview_content'] ?? ''));
        $data['comment_enabled'] = (int)($data['comment_enabled'] ?? 1);
        $data['excerpt_auto_generated'] = (int)($data['excerpt_auto_generated'] ?? 1);
        $data['seo_auto_generated'] = (int)($data['seo_auto_generated'] ?? 1);

        if ($data['access_type'] !== 'points') {
            $data['points_cost'] = 0;
        }

        $content = trim((string)($data['content'] ?? ($article->content ?? '')));
        $summary = trim((string)($data['summary'] ?? ($article->summary ?? '')));
        if ((int)$data['excerpt_auto_generated'] === 1 && $summary === '') {
            $data['summary'] = $this->extractPlainText($content, 180);
        }

        $seoDescription = trim((string)($data['seo_description'] ?? ($article->seo_description ?? '')));
        if ((int)$data['seo_auto_generated'] === 1 && $seoDescription === '') {
            $data['seo_description'] = $data['summary'] ?: $this->extractPlainText($content, 180);
        }

        if (empty($data['seo_title']) && !empty($data['title'])) {
            $data['seo_title'] = $data['title'];
        }

        if ($data['preview_mode'] === 'auto' && $data['preview_content'] === '') {
            $data['preview_content'] = $this->extractPlainText($content, 220);
        }

        if ($data['preview_mode'] === 'summary' && $data['preview_content'] === '') {
            $data['preview_content'] = $data['summary'] ?? '';
        }

        return $data;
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
