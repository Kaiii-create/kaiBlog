<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\SystemLog;
use app\common\trait_\ApiResponse;

class SystemLogController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = max(1, (int)$this->request->get('page', 1));
        $pageSize = (int)$this->request->get('pageSize', $this->request->get('page_size', 10));
        $pageSize = $pageSize > 0 ? min($pageSize, 100) : 10;
        $keyword = trim((string)$this->request->get('keyword', ''));
        $module = trim((string)$this->request->get('module_name', ''));
        $status = $this->request->get('result_status', '');

        $query = SystemLog::order('id', 'desc');

        if ($keyword !== '') {
            $query->where(function ($sub) use ($keyword) {
                $sub->whereLike('admin_name', "%{$keyword}%")
                    ->whereOrLike('operation_name', "%{$keyword}%")
                    ->whereOrLike('route_path', "%{$keyword}%")
                    ->whereOrLike('result_message', "%{$keyword}%");
            });
        }

        if ($module !== '') {
            $query->where('module_name', $module);
        }

        if ($status !== '' && $status !== null) {
            $query->where('result_status', (int)$status);
        }

        $total = $query->count();
        $list = $query->page($page, $pageSize)->select();

        return $this->success([
            'list' => $list,
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_page' => (int)ceil($total / $pageSize),
            ],
            'modules' => SystemLog::distinct(true)->column('module_name'),
        ]);
    }
}
