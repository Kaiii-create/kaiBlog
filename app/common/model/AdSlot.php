<?php
namespace app\common\model;

use think\Model;
use think\model\concern\SoftDelete;

class AdSlot extends Model
{
    use SoftDelete;

    protected $table = 'ad_slots';
    protected $deleteTime = 'deleted_at';

    public function ads()
    {
        return $this->hasMany(Ad::class, 'slot_id', 'id')->order('sort', 'asc')->order('id', 'desc');
    }
}
