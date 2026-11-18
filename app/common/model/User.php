<?php
namespace app\common\model;

use think\Model;
use think\model\concern\SoftDelete;

class User extends Model
{
    use SoftDelete;
    protected $table = 'users';
    protected $deleteTime = 'deleted_at';
    protected $hidden = ['password'];

    public function pointsLogs()
    {
        return $this->hasMany(PointsLog::class, 'user_id');
    }

    public function articleUnlocks()
    {
        return $this->hasMany(ArticleUnlockLog::class, 'user_id');
    }

    public function tutorialUnlocks()
    {
        return $this->hasMany(TutorialUnlockLog::class, 'user_id');
    }

    public function signinLogs()
    {
        return $this->hasMany(UserSigninLog::class, 'user_id');
    }
}
