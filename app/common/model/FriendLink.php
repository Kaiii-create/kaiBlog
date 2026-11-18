<?php
namespace app\common\model;

use think\Model;
use think\model\concern\SoftDelete;

class FriendLink extends Model
{
    use SoftDelete;

    protected $table = 'friend_links';
    protected $deleteTime = 'deleted_at';
}
