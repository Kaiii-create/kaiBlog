<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\Admin;
use app\common\model\AdminRole;
use app\common\trait_\ApiResponse;

class AdminController extends BaseController
{
    use ApiResponse;

    protected function isSuperAdminAccount(int $adminId): bool
    {
        if ($adminId === 1) {
            return true;
        }

        return AdminRole::where('admin_id', $adminId)->where('role_id', 1)->count() > 0;
    }

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);
        $keyword = $this->request->get('keyword');

        $query = Admin::with('roles')->order('id', 'asc');
        if ($keyword) {
            $query->where('username|nickname', 'like', "%{$keyword}%");
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $admin = Admin::with('roles')->find($id);
        if (!$admin) {
            return $this->error('管理员不存在', 404);
        }

        return $this->success($admin);
    }

    public function save()
    {
        $data = $this->request->post();
        $rules = [
            'username' => 'require|alphaDash|length:3,50|unique:admins',
            'password' => 'require|length:10,72',
        ];
        $validate = new \think\Validate($rules);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $admin = Admin::create([
            'username' => $data['username'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'nickname' => $data['nickname'] ?? $data['username'],
            'role' => $data['role'] ?? 'admin',
            'status' => $data['status'] ?? 1,
        ]);

        if (!empty($data['role_ids'])) {
            foreach ($data['role_ids'] as $roleId) {
                AdminRole::create([
                    'admin_id' => $admin->id,
                    'role_id' => $roleId,
                ]);
            }
        }

        return $this->success($admin, '创建成功');
    }

    public function update($id)
    {
        $admin = Admin::find($id);
        if (!$admin) {
            return $this->error('管理员不存在', 404);
        }

        $data = $this->request->put();
        if (!empty($data['password']) && (strlen($data['password']) < 10 || strlen($data['password']) > 72)) {
            return $this->error('密码长度需为 10-72 位');
        }
        $isSuperAdmin = $this->isSuperAdminAccount((int) $id);
        $updateData = [];

        if ($isSuperAdmin) {
            if (empty($data['password'])) {
                return $this->error('超级管理员仅允许修改密码');
            }

            $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            if (!empty($data['nickname'])) {
                $updateData['nickname'] = $data['nickname'];
            }
            if (!empty($data['password'])) {
                $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            if (isset($data['status'])) {
                $updateData['status'] = $data['status'];
            }
            if (!empty($data['role'])) {
                $updateData['role'] = $data['role'];
            }
        }

        if (!empty($updateData)) {
            $admin->save($updateData);
        }

        if (!$isSuperAdmin && isset($data['role_ids'])) {
            AdminRole::where('admin_id', $id)->delete();
            foreach ($data['role_ids'] as $roleId) {
                AdminRole::create([
                    'admin_id' => $id,
                    'role_id' => $roleId,
                ]);
            }
        }

        return $this->success($admin, '更新成功');
    }

    public function delete($id)
    {
        if ($this->isSuperAdminAccount((int) $id)) {
            return $this->error('超级管理员禁止删除');
        }

        $admin = Admin::find($id);
        if (!$admin) {
            return $this->error('管理员不存在', 404);
        }

        Admin::where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        AdminRole::where('admin_id', $id)->delete();

        return $this->success(null, '删除成功');
    }
}
