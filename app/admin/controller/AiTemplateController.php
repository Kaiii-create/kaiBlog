<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\trait_\ApiResponse;
use app\common\model\AiTemplate;

class AiTemplateController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', $this->request->get('pageSize', 20));
        $status = $this->request->get('status', '');
        $keyword = trim((string)$this->request->get('keyword', ''));

        $query = AiTemplate::order('id', 'desc');

        if ($status !== '' && $status !== null) {
            $query->where('status', (int)$status);
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->whereLike('name', "%{$keyword}%")
                  ->whereOrLike('prompt', "%{$keyword}%");
            });
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $item = AiTemplate::find($id);
        if (!$item) return $this->error('不存在', 404);
        return $this->success($item);
    }

    public function save()
    {
        $data = $this->request->post();
        $rules = ['name' => 'require|max:100', 'prompt' => 'require'];
        $validate = new \think\Validate($rules);
        if (!$validate->check($data)) return $this->error($validate->getError());

        $item = AiTemplate::create($data);
        return $this->success($item, '创建成功');
    }

    public function update($id)
    {
        $item = AiTemplate::find($id);
        if (!$item) return $this->error('不存在', 404);
        $item->save($this->request->put());
        return $this->success($item, '更新成功');
    }

    public function delete($id)
    {
        $item = AiTemplate::find($id);
        if (!$item) return $this->error('不存在', 404);
        $item->delete();
        return $this->success(null, '删除成功');
    }
}
