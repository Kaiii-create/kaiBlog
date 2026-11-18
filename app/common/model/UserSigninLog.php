<?php
namespace app\common\model;

use think\Model;

class UserSigninLog extends Model
{
    protected $table = 'user_signin_logs';

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
