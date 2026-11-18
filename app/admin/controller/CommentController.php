<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\Article;
use app\common\model\Comment;
use app\common\model\Message;
use app\common\trait_\ApiResponse;

class CommentController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);
        $status = $this->request->get('status');
        $targetType = $this->request->get('target_type');
        $keyword = $this->request->get('keyword');

        $query = Comment::with('user')->order('created_at', 'desc');
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }
        if ($targetType) {
            $query->where('target_type', $targetType);
        }
        if ($keyword) {
            $query->whereLike('content', "%{$keyword}%");
        }

        return $this->paginate($query, $page, $pageSize);
    }

    /**
     * PUT /api/admin/comments/:id/audit
     */
    public function audit($id)
    {
        $comment = Comment::find($id);
        if (!$comment) {
            return $this->error('评论不存在', 404);
        }

        $data = $this->request->put();
        $nextStatus = (int) ($data['status'] ?? -1);
        if (!in_array($nextStatus, [0, 1, 2], true)) {
            return $this->error('状态值无效');
        }

        $oldStatus = (int) $comment->status;
        $comment->status = $nextStatus;
        $comment->save();

        if ($oldStatus !== $nextStatus) {
            $this->syncCommentCount($comment, $oldStatus, $nextStatus);
        }

        if ($comment->user_id && $oldStatus !== $nextStatus) {
            if ($nextStatus === 1) {
                Message::send(
                    'user',
                    $comment->user_id,
                    'approve',
                    '你的评论已通过审核',
                    mb_substr($comment->content, 0, 100),
                    [
                        'from_type' => 'admin',
                        'from_id' => $this->request->admin_id,
                        'target_type' => $comment->target_type,
                        'target_id' => $comment->target_id,
                    ]
                );
            } elseif ($nextStatus === 2) {
                Message::send(
                    'user',
                    $comment->user_id,
                    'reject',
                    '你的评论未通过审核',
                    mb_substr($comment->content, 0, 100),
                    [
                        'from_type' => 'admin',
                        'from_id' => $this->request->admin_id,
                        'target_type' => $comment->target_type,
                        'target_id' => $comment->target_id,
                    ]
                );
            }
        }

        return $this->success($comment, '审核成功');
    }

    public function delete($id)
    {
        $comment = Comment::find($id);
        if (!$comment) {
            return $this->error('评论不存在', 404);
        }

        if ((int) $comment->status === 1) {
            $this->syncCommentCount($comment, 1, -1);
        }

        Comment::where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);

        return $this->success(null, '删除成功');
    }

    private function syncCommentCount(Comment $comment, int $oldStatus, int $newStatus): void
    {
        if ($comment->target_type !== 'article') {
            return;
        }

        if ($oldStatus !== 1 && $newStatus === 1) {
            Article::where('id', $comment->target_id)->inc('comment_count')->update();
            return;
        }

        if ($oldStatus === 1 && $newStatus !== 1) {
            Article::where('id', $comment->target_id)->dec('comment_count')->update();
        }
    }
}
