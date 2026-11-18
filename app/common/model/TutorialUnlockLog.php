<?php
namespace app\common\model;

use think\Model;

class TutorialUnlockLog extends Model
{
    protected $table = 'tutorial_unlock_logs';

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tutorial()
    {
        return $this->belongsTo(Tutorial::class, 'tutorial_id');
    }
}
