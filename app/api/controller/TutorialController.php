<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\BrowseHistory;
use app\common\model\PointsLog;
use app\common\model\Tutorial;
use app\common\model\TutorialChapter;
use app\common\model\TutorialUnlockLog;
use app\common\model\User;
use app\common\trait_\ApiResponse;
use app\common\util\Jwt;
use think\facade\Db;

class TutorialController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);
        $keyword = $this->request->get('keyword');
        $categoryId = $this->request->get('category_id');

        $query = Tutorial::with(['category'])
            ->where('status', 1)
            ->order('sort', 'asc')
            ->order('id', 'desc');

        if ($keyword) {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->whereLike('title', "%{$keyword}%")
                    ->whereOrLike('description', "%{$keyword}%");
            });
        }
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $tutorial = Tutorial::with([
            'category',
            'chapters' => function ($query) {
                $query->where('status', 1)
                    ->field([
                        'id',
                        'tutorial_id',
                        'parent_id',
                        'title',
                        'summary',
                        'sort',
                        'view_count',
                        'created_at',
                        'updated_at',
                    ])
                    ->fieldRaw("CASE WHEN (COALESCE(content, '') <> '' OR COALESCE(markdown, '') <> '') THEN 1 ELSE 0 END AS is_readable")
                    ->order('sort', 'asc');
            }
        ])
            ->where('id', (int)$id)
            ->find();

        if (!$tutorial || (int)$tutorial->status !== 1) {
            return $this->error('教程不存在', 404);
        }

        $user = $this->resolveCurrentUser();
        $access = $this->resolveTutorialAccess($tutorial, $user);
        $payload = $tutorial->toArray();

        if (!$access['can_view_full']) {
            $payload['content'] = $access['preview_content'];
            $payload['markdown'] = $access['preview_content'];
            $payload['chapters'] = [];
        }

        $payload['access'] = $access;

        Tutorial::where('id', $tutorial->id)->inc('view_count')->update();
        $payload['view_count'] = ($payload['view_count'] ?? 0) + 1;

        if ($user) {
            try {
                BrowseHistory::create([
                    'user_id' => $user->id,
                    'target_type' => 'tutorial',
                    'target_id' => $tutorial->id,
                    'ip' => $this->request->ip(),
                    'user_agent' => $this->request->header('User-Agent'),
                ]);
            } catch (\Throwable $e) {
            }
        }

        return $this->success($payload);
    }

    public function unlock($id)
    {
        $user = User::find($this->request->user_id);
        if (!$user) {
            return $this->error('用户不存在', 404);
        }

        $tutorial = Tutorial::find($id);
        if (!$tutorial || (int)$tutorial->status !== 1) {
            return $this->error('教程不存在', 404);
        }
        if (($tutorial->access_type ?? 'public') !== 'points') {
            return $this->error('该教程无需积分解锁');
        }

        $existing = TutorialUnlockLog::where('user_id', $user->id)
            ->where('tutorial_id', $tutorial->id)
            ->where('status', 1)
            ->find();
        if ($existing) {
            return $this->success([
                'unlocked' => true,
                'points' => (int)$user->points,
            ], '已解锁');
        }

        $pointsCost = max(0, (int)$tutorial->points_cost);
        if ((int)$user->points < $pointsCost) {
            return $this->error('积分不足，无法解锁');
        }

        Db::transaction(function () use ($user, $tutorial, $pointsCost) {
            $freshUser = User::lock(true)->find($user->id);
            if (!$freshUser || (int)$freshUser->points < $pointsCost) {
                throw new \RuntimeException('积分不足，无法解锁');
            }

            TutorialUnlockLog::create([
                'user_id' => $freshUser->id,
                'tutorial_id' => $tutorial->id,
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
                'related_type' => 'tutorial',
                'related_id' => $tutorial->id,
                'remark' => '解锁教程《' . $tutorial->title . '》',
            ]);
        });

        $user = User::find($user->id);
        return $this->success([
            'unlocked' => true,
            'points' => (int)$user->points,
        ], '解锁成功');
    }

    public function chapters($id)
    {
        $tutorial = Tutorial::where('id', (int)$id)->find();
        if (!$tutorial || (int)$tutorial->status !== 1) {
            return $this->error('教程不存在', 404);
        }

        $user = $this->resolveCurrentUser();
        $access = $this->resolveTutorialAccess($tutorial, $user);
        if (!$access['can_view_full']) {
            return $this->error('请先登录或解锁教程后查看章节', 403, [
                'access' => $access,
            ]);
        }

        $chapters = TutorialChapter::where('tutorial_id', $tutorial->id)
            ->where('status', 1)
            ->order('sort', 'asc')
            ->select();

        return $this->success($this->buildTree($chapters->toArray()));
    }

    public function chapterRead($id)
    {
        $chapter = TutorialChapter::with(['tutorial.category'])->find($id);
        if (!$chapter || (int)$chapter->status !== 1) {
            return $this->error('章节不存在', 404);
        }

        $tutorial = $chapter->tutorial;
        if (!$tutorial || (int)$tutorial->status !== 1) {
            return $this->error('教程不存在', 404);
        }

        $user = $this->resolveCurrentUser();
        $access = $this->resolveTutorialAccess($tutorial, $user);
        $payload = $chapter->toArray();
        $payload['access'] = $access;

        if (!$access['can_view_full']) {
            $payload['content'] = $access['preview_content'];
            $payload['markdown'] = $access['preview_content'];
            return $this->success($payload);
        }

        TutorialChapter::where('id', $id)->inc('view_count')->update();
        $payload['view_count'] = ($payload['view_count'] ?? 0) + 1;

        if ($user) {
            try {
                BrowseHistory::create([
                    'user_id' => $user->id,
                    'target_type' => 'tutorial_chapter',
                    'target_id' => $id,
                    'ip' => $this->request->ip(),
                    'user_agent' => $this->request->header('User-Agent'),
                ]);
            } catch (\Throwable $e) {
            }
        }

        return $this->success($payload);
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

    private function resolveTutorialAccess(Tutorial $tutorial, ?User $user): array
    {
        $accessType = $tutorial->access_type ?: 'public';
        $isLoggedIn = $user !== null;
        $pointsCost = max(0, (int)$tutorial->points_cost);
        $isUnlocked = false;

        if ($user) {
            $isUnlocked = TutorialUnlockLog::where('user_id', $user->id)
                ->where('tutorial_id', $tutorial->id)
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
            'comment_enabled' => (int)$tutorial->comment_enabled === 1,
            'preview_content' => $this->resolvePreviewContent($tutorial),
        ];
    }

    private function resolvePreviewContent(Tutorial $tutorial): string
    {
        if (!empty($tutorial->preview_content)) {
            return (string)$tutorial->preview_content;
        }
        if (($tutorial->preview_mode ?? 'summary') === 'auto') {
            return $this->extractPlainText((string)$tutorial->content, 220);
        }
        if (!empty($tutorial->description)) {
            return (string)$tutorial->description;
        }
        return $this->extractPlainText((string)$tutorial->content, 180);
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
