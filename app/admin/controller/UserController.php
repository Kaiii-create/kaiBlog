<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\trait_\ApiResponse;
use app\common\model\PointsLog;
use app\common\model\User;
use think\facade\Db;

class UserController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', $this->request->get('pageSize', 10));
        $keyword = trim((string)$this->request->get('keyword', ''));
        $status = $this->request->get('status', '');

        $query = User::order('id', 'desc');
        if ($keyword !== '') {
            $query->where('username|nickname|email', 'like', "%{$keyword}%");
        }

        if ($status !== '' && $status !== null) {
            $query->where('status', (int)$status);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $user = User::find($id);
        if (!$user) return $this->error('用户不存在', 404);

        $data = $user->toArray();
        $data['points_logs_count'] = PointsLog::where('user_id', $id)->count();
        return $this->success($data);
    }

    /**
     * 禁用/启用用户
     * PUT /api/admin/users/:id/status
     */
    public function status($id)
    {
        $user = User::find($id);
        if (!$user) return $this->error('用户不存在', 404);

        $data = $this->request->put();
        $user->status = $data['status'];
        $user->save();
        return $this->success($user, '操作成功');
    }

    /**
     * 调整用户积分
     * PUT /admin/users/:id/points
     */
    public function points($id)
    {
        $user = User::find($id);
        if (!$user) return $this->error('用户不存在', 404);

        $data = $this->request->put();
        $changeAmount = (int)($data['change_amount'] ?? 0);
        $remark = trim((string)($data['remark'] ?? '管理员调整积分'));
        if ($changeAmount === 0) {
            return $this->error('调整积分不能为 0');
        }

        try {
            Db::transaction(function () use ($user, $changeAmount, $remark) {
                $freshUser = User::lock(true)->find($user->id);
                if (!$freshUser) {
                    throw new \RuntimeException('用户不存在');
                }

                $nextPoints = (int)$freshUser->points + $changeAmount;
                if ($nextPoints < 0) {
                    throw new \RuntimeException('积分不足，无法扣减');
                }

                $freshUser->points = $nextPoints;
                $freshUser->save();

                PointsLog::create([
                    'user_id' => $freshUser->id,
                    'change_type' => 'admin_adjust',
                    'change_amount' => $changeAmount,
                    'balance_after' => $nextPoints,
                    'related_type' => 'user',
                    'related_id' => $freshUser->id,
                    'remark' => $remark,
                ]);
            });
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage());
        }

        return $this->success(User::find($id), '积分调整成功');
    }

    /**
     * 用户积分流水
     * GET /admin/users/:id/points-logs
     */
    public function pointsLogs($id)
    {
        $user = User::find($id);
        if (!$user) return $this->error('用户不存在', 404);

        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = PointsLog::where('user_id', $id)->order('id', 'desc');
        return $this->paginate($query, $page, $pageSize);
    }
}
