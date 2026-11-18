<?php
namespace app\common\model;

use think\Model;

class UserLoginLog extends Model
{
    protected $table = 'user_login_logs';
    protected $autoWriteTimestamp = 'datetime';
}
