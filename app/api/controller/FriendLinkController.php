<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\FriendLink;
use app\common\trait_\ApiResponse;

class FriendLinkController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $list = FriendLink::where('status', 1)
            ->order('sort', 'asc')
            ->order('id', 'desc')
            ->select();

        return $this->success($list);
    }
}
