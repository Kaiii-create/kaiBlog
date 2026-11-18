<?php
namespace app\common\model;

use think\Model;

class PointsLog extends Model
{
    protected $table = 'points_logs';

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
