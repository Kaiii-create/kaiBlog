<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\Article;
use app\common\model\ArticleTag;
use app\common\model\ArticleUnlockLog;
use app\common\model\BrowseHistory;
use app\common\model\Category;
use app\common\model\Favorite;
use app\common\model\Like;
use app\common\model\PointsLog;
use app\common\model\User;
use app\common\trait_\ApiResponse;
use app\common\util\Jwt;
use think\facade\Db;

class ArticleController extends BaseController
{
    use ApiResponse;

    /**
     * 文章列表（公开）
     * GET /api/articles
     */
    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);
        $categoryId = $this->request->get('category_id');
        $categorySlug = $this->request->get('category_slug');
        $tagId = $this->request->get('tag_id');
        $keyword = $this->request->get('keyword');

        $articleCategoryIds = Category::where('content_type', 'article')
            ->where('status', 1)
            ->column('id');

        $query = Article::with(['category', 'admin', 'tags'])
            ->where('status', 1)
            ->whereIn('category_id', $articleCategoryIds ?: [0])
            ->order('is_top', 'desc')
            ->order('published_at', 'desc');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($categorySlug) {
            $category = Category::where('slug', $categorySlug)->where('content_type', 'article')->find();
            $query->where('category_id', $category ? $category->id : 0);
        }
        if ($keyword) {
            $query->where('title', 'like', "%{$keyword}%");
        }
        if ($tagId) {
            $articleIds = ArticleTag::where('tag_id', $tagId)->column('article_id');
            $query->whereIn('id', $articleIds ?: [0]);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    /**
     * 文章详情（公开）
     * GET /api/articles/:id
     */
    public function read($id)
    {
        $article = Article::with(['category', 'admin', 'tags'])
            ->where('id', (int)$id)
            ->find();
        if (!$article || (int)$article->status !== 1) {
            return $this->error('文章不存在', 404);
        }

        $user = $this->resolveCurrentUser();
        $access = $this->resolveArticleAccess($article, $user);
        $payload = $article->toArray();

        if (!$access['can_view_full']) {
            $payload['content'] = $access['preview_content'];
            $payload['markdown'] = $access['preview_content'];
        }

        $payload['is_liked'] = false;
        $payload['is_favorited'] = false;
        if ($user) {
            $payload['is_liked'] = Like::where('user_id', $user->id)
                ->where('target_type', 'article')
                ->where('target_id', $article->id)
                ->count() > 0;
            $payload['is_favorited'] = Favorite::where('user_id', $user->id)
                ->where('target_type', 'article')
                ->where('target_id', $article->id)
                ->count() > 0;
        }

        $payload['access'] = $access;

        Article::where('id', $article->id)->inc('view_count')->update();
        $payload['view_count'] = ($payload['view_count'] ?? 0) + 1;

        if ($user) {
            try {
                BrowseHistory::create([
                    'user_id' => $user->id,
                    'target_type' => 'article',
                    'target_id' => $article->id,
                    'ip' => $this->request->ip(),
                    'user_agent' => $this->request->header('User-Agent'),
                ]);
            } catch (\Throwable $e) {
            }
        }

        return $this->success($payload);
    }

    /**
     * 用户积分解锁文章
     * POST /api/user/articles/:id/unlock
     */
    public function unlock($id)
    {
        $user = User::find($this->request->user_id);
        if (!$user) {
            return $this->error('用户不存在', 404);
        }

        $article = Article::find($id);
        if (!$article || (int)$article->status !== 1) {
            return $this->error('文章不存在', 404);
        }
        if (($article->access_type ?? 'public') !== 'points') {
            return $this->error('该文章无需积分解锁');
        }

        $existing = ArticleUnlockLog::where('user_id', $user->id)
            ->where('article_id', $article->id)
            ->where('status', 1)
            ->find();
        if ($existing) {
            return $this->success([
                'unlocked' => true,
                'points' => (int)$user->points,
            ], '已解锁');
        }

        $pointsCost = max(0, (int)$article->points_cost);
        if ((int)$user->points < $pointsCost) {
            return $this->error('积分不足，无法解锁');
        }

        Db::transaction(function () use ($user, $article, $pointsCost) {
            $freshUser = User::lock(true)->find($user->id);
            if (!$freshUser || (int)$freshUser->points < $pointsCost) {
                throw new \RuntimeException('积分不足，无法解锁');
            }

            ArticleUnlockLog::create([
                'user_id' => $freshUser->id,
                'article_id' => $article->id,
                'points_cost' => $pointsCost,
                'status' => 1,
            ]);

            $freshUser->points = max(0, (int)$freshUser->points - $pointsCost);
            $freshUser->save();

            PointsLog::create([
                'user_id' => $freshUser->id,
                'change_type' => 'unlock',
                'change_amount' => -$pointsCost,
                'balance_after' => (int)$freshUser->points,
                'related_type' => 'article',
                'related_id' => $article->id,
                'remark' => '解锁文章《' . $article->title . '》',
            ]);
        });

        $user = User::find($user->id);
        return $this->success([
            'unlocked' => true,
            'points' => (int)$user->points,
        ], '解锁成功');
    }

    public function like($id)
    {
        $userId = $this->request->user_id;
        $article = Article::find($id);
        if (!$article) return $this->error('文章不存在', 404);

        $exist = Like::where('user_id', $userId)
            ->where('target_type', 'article')
            ->where('target_id', $id)
            ->find();

        if ($exist) {
            $exist->delete();
            $article->dec('like_count')->update();
            return $this->success(['liked' => false], '取消点赞');
        }

        Like::create([
            'user_id' => $userId,
            'target_type' => 'article',
            'target_id' => $id,
        ]);
        $article->inc('like_count')->update();
        return $this->success(['liked' => true], '点赞成功');
    }

    public function favorite($id)
    {
        $userId = $this->request->user_id;
        $article = Article::find($id);
        if (!$article) return $this->error('文章不存在', 404);

        $exist = Favorite::where('user_id', $userId)
            ->where('target_type', 'article')
            ->where('target_id', $id)
            ->find();

        if ($exist) {
            $exist->delete();
            return $this->success(['favorited' => false], '取消收藏');
        }

        Favorite::create([
            'user_id' => $userId,
            'target_type' => 'article',
            'target_id' => $id,
        ]);
        return $this->success(['favorited' => true], '收藏成功');
    }

    public function favorites()
    {
        $userId = $this->request->user_id;
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = Favorite::where('user_id', $userId)
            ->where('target_type', 'article')
            ->order('created_at', 'desc');

        $total = $query->count();
        $favorites = $query->page($page, $pageSize)->select();
        $articleIds = $favorites->column('target_id');
        $articles = Article::whereIn('id', $articleIds ?: [0])->with(['category'])->select();

        return $this->success([
            'list' => $articles,
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_page' => ceil($total / $pageSize),
            ]
        ]);
    }

    private function resolveCurrentUser(): ?User
    {
        $token = $this->request->header('Authorization', '');
        if (strpos($token, 'Bearer ') === 0) {
            $token = substr($token, 7);
        }
        if ($token === '') {
            return null;
        }

        $payload = Jwt::decode($token);
        if (!$payload || empty($payload['user_id'])) {
            return null;
        }

        return User::find($payload['user_id']);
    }

    private function resolveArticleAccess(Article $article, ?User $user): array
    {
        $accessType = $article->access_type ?: 'public';
        $isLoggedIn = $user !== null;
        $pointsCost = max(0, (int)$article->points_cost);
        $isUnlocked = false;

        if ($user) {
            $isUnlocked = ArticleUnlockLog::where('user_id', $user->id)
                ->where('article_id', $article->id)
                ->where('status', 1)
                ->count() > 0;
        }

        $canViewFull = $accessType === 'public'
            || ($accessType === 'login' && $isLoggedIn)
            || ($accessType === 'points' && ($isUnlocked || $pointsCost === 0));

        return [
            'type' => $accessType,
            'can_view_full' => $canViewFull,
            'is_logged_in' => $isLoggedIn,
            'is_unlocked' => $isUnlocked,
            'points_cost' => $pointsCost,
            'user_points' => $user ? (int)$user->points : 0,
            'comment_enabled' => (int)$article->comment_enabled === 1,
            'preview_content' => $this->resolvePreviewContent($article),
        ];
    }

    private function resolvePreviewContent(Article $article): string
    {
        if (!empty($article->preview_content)) {
            return (string)$article->preview_content;
        }

        if (($article->preview_mode ?? 'summary') === 'auto') {
            return $this->extractPlainText((string)$article->content, 220);
        }

        if (!empty($article->summary)) {
            return (string)$article->summary;
        }

        return $this->extractPlainText((string)$article->content, 180);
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
