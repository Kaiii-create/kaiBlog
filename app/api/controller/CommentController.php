<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\Admin;
use app\common\model\Article;
use app\common\model\Comment;
use app\common\model\Message;
use app\common\model\Tutorial;
use app\common\model\TutorialChapter;
use app\common\model\User;
use app\common\trait_\ApiResponse;
use app\common\util\Jwt;

class CommentController extends BaseController
{
    use ApiResponse;

    /**
     * GET /api/comments
     */
    public function index()
    {
        $targetType = $this->request->get('target_type', 'article');
        $targetId = (int) $this->request->get('target_id');
        $page = (int) $this->request->get('page', 1);
        $pageSize = (int) $this->request->get('page_size', 10);

        if ($targetId <= 0) {
            return $this->error('缺少 target_id 参数');
        }

        $availability = $this->resolveCommentAvailability($targetType, $targetId);
        if ($availability !== true) {
            return $availability;
        }

        $currentUserId = $this->resolveCurrentUserId();

        $query = Comment::with([
            'user',
            'children' => function ($query) use ($currentUserId) {
                $query->with('user')
                    ->where(function ($statusQuery) use ($currentUserId) {
                        $statusQuery->where('status', 1);
                        if ($currentUserId) {
                            $statusQuery->whereOr(function ($selfQuery) use ($currentUserId) {
                                $selfQuery->where('user_id', $currentUserId)
                                    ->whereIn('status', [0, 2]);
                            });
                        }
                    })
                    ->order('created_at', 'asc');
            },
            'children.user',
        ])
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('parent_id', 0)
            ->where(function ($statusQuery) use ($currentUserId) {
                $statusQuery->where('status', 1);
                if ($currentUserId) {
                    $statusQuery->whereOr(function ($selfQuery) use ($currentUserId) {
                        $selfQuery->where('user_id', $currentUserId)
                            ->whereIn('status', [0, 2]);
                    });
                }
            })
            ->order('created_at', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    /**
     * POST /api/user/comments
     */
    public function save()
    {
        $data = $this->request->post();
        if (empty($data['target_type']) || empty($data['target_id']) || empty($data['content'])) {
            return $this->error('参数不完整');
        }

        $targetType = (string) $data['target_type'];
        $targetId = (int) $data['target_id'];
        $content = trim((string) $data['content']);

        $availability = $this->resolveCommentAvailability($targetType, $targetId);
        if ($availability !== true) {
            return $availability;
        }

        if (mb_strlen($content) < 2 || mb_strlen($content) > 1000) {
            return $this->error('评论内容长度需在 2 到 1000 个字符之间');
        }

        $userId = (int) $this->request->user_id;
        $user = User::find($userId);
        if (!$user) {
            return $this->error('用户不存在', 404);
        }

        $parentId = (int) ($data['parent_id'] ?? 0);
        if ($parentId > 0) {
            $parentComment = Comment::find($parentId);
            if (!$parentComment || $parentComment->target_type !== $targetType || (int) $parentComment->target_id !== $targetId) {
                return $this->error('回复的评论不存在');
            }
        }

        $comment = Comment::create([
            'user_id' => $userId,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'parent_id' => $parentId,
            'content' => $content,
            'status' => 0,
            'ip' => $this->request->ip(),
            'user_agent' => $this->request->header('User-Agent'),
        ]);

        $admins = Admin::where('status', 1)->select();
        $userName = $user->nickname ?: $user->username;
        $targetName = $this->getTargetName($targetType, $targetId);

        foreach ($admins as $admin) {
            Message::send(
                'admin',
                $admin->id,
                'comment',
                "{$userName} 评论了 {$targetName}",
                mb_substr($content, 0, 100),
                [
                    'from_type' => 'user',
                    'from_id' => $userId,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                ]
            );
        }

        if ($parentId > 0) {
            $parentComment = Comment::find($parentId);
            if ($parentComment && $parentComment->user_id && (int) $parentComment->user_id !== $userId) {
                Message::send(
                    'user',
                    $parentComment->user_id,
                    'reply',
                    "{$userName} 回复了你的评论",
                    mb_substr($content, 0, 100),
                    [
                        'from_type' => 'user',
                        'from_id' => $userId,
                        'target_type' => $targetType,
                        'target_id' => $targetId,
                    ]
                );
            }
        }

        return $this->success($comment, '评论已提交，审核通过后展示');
    }

    private function resolveCommentAvailability(string $targetType, int $targetId)
    {
        if ($targetType === 'article') {
            $article = Article::find($targetId);
            if (!$article || (int) $article->status !== 1) {
                return $this->error('文章不存在', 404);
            }
            if ((int) ($article->comment_enabled ?? 1) !== 1) {
                return $this->success([
                    'list' => [],
                    'pagination' => [
                        'page' => 1,
                        'page_size' => 10,
                        'total' => 0,
                        'total_page' => 0,
                    ],
                ]);
            }

            return true;
        }

        if ($targetType === 'tutorial') {
            $tutorial = Tutorial::find($targetId);
            if (!$tutorial || (int) $tutorial->status !== 1) {
                return $this->error('教程不存在', 404);
            }
            if ((int) ($tutorial->comment_enabled ?? 1) !== 1) {
                return $this->success([
                    'list' => [],
                    'pagination' => [
                        'page' => 1,
                        'page_size' => 10,
                        'total' => 0,
                        'total_page' => 0,
                    ],
                ]);
            }

            return true;
        }

        if ($targetType === 'tutorial_chapter') {
            $chapter = TutorialChapter::with(['tutorial'])->find($targetId);
            if (!$chapter || (int) $chapter->status !== 1 || !$chapter->tutorial || (int) $chapter->tutorial->status !== 1) {
                return $this->error('章节不存在', 404);
            }
            if ((int) ($chapter->tutorial->comment_enabled ?? 1) !== 1) {
                return $this->success([
                    'list' => [],
                    'pagination' => [
                        'page' => 1,
                        'page_size' => 10,
                        'total' => 0,
                        'total_page' => 0,
                    ],
                ]);
            }

            return true;
        }

        return $this->error('不支持的评论对象');
    }

    private function resolveCurrentUserId(): ?int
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

        return (int) $payload['user_id'];
    }

    private function getTargetName(string $targetType, int $targetId): string
    {
        switch ($targetType) {
            case 'article':
                $article = Article::find($targetId);
                return $article ? '文章《' . $article->title . '》' : '文章';
            case 'tutorial_chapter':
                $chapter = TutorialChapter::find($targetId);
                return $chapter ? '章节《' . $chapter->title . '》' : '章节';
            case 'tutorial':
                $tutorial = Tutorial::find($targetId);
                return $tutorial ? '教程《' . $tutorial->title . '》' : '教程';
            default:
                return '内容';
        }
    }
}
