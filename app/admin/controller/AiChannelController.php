<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\model\AiChannel;
use app\common\trait_\ApiResponse;

class AiChannelController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', $this->request->get('pageSize', 20));
        $keyword = trim((string)$this->request->get('keyword', ''));
        $type = trim((string)$this->request->get('type', ''));
        $status = $this->request->get('status', '');

        $query = AiChannel::order('sort', 'asc')->order('id', 'asc');

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->whereLike('name', "%{$keyword}%")
                    ->whereOrLike('model_name', "%{$keyword}%")
                    ->whereOrLike('api_url', "%{$keyword}%");
            });
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($status !== '' && $status !== null) {
            $query->where('status', (int)$status);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function read($id)
    {
        $channel = AiChannel::find($id);
        if (!$channel) {
            return $this->error('渠道不存在', 404);
        }

        return $this->success($channel);
    }

    public function save()
    {
        $data = $this->normalizeChannelData($this->request->post());
        $rules = ['name' => 'require|max:100', 'type' => 'require', 'api_key' => 'require'];
        $validate = new \think\Validate($rules);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $channel = AiChannel::create($data);
        return $this->success($channel, '创建成功');
    }

    public function update($id)
    {
        $channel = AiChannel::find($id);
        if (!$channel) {
            return $this->error('渠道不存在', 404);
        }

        $channel->save($this->normalizeChannelData($this->request->put()));
        return $this->success($channel, '更新成功');
    }

    public function delete($id)
    {
        $channel = AiChannel::find($id);
        if (!$channel) {
            return $this->error('渠道不存在', 404);
        }

        $channel->delete();
        return $this->success(null, '删除成功');
    }

    public function test($id)
    {
        $channel = AiChannel::find($id);
        if (!$channel) {
            return $this->error('渠道不存在', 404);
        }

        try {
            $result = \app\common\service\AiService::generate(
                $channel,
                '请回复“连接成功”四个字。',
                '你是一个测试助手，请简短回复。'
            );

            return $this->success([
                'response' => $result['content'] ?? '',
                'input_tokens' => $result['input_tokens'],
                'output_tokens' => $result['output_tokens'],
                'cost_time' => $result['cost_time'],
            ], '连接测试成功');
        } catch (\Exception $e) {
            return $this->error('连接测试失败: ' . $e->getMessage());
        }
    }

    private function normalizeChannelData(array $data): array
    {
        if (array_key_exists('model', $data) && !array_key_exists('model_name', $data)) {
            $data['model_name'] = $data['model'];
        }

        unset($data['model']);

        return $data;
    }
}
