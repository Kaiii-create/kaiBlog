<?php
namespace app\common\model;

use think\Model;
use think\model\concern\SoftDelete;

class Ad extends Model
{
    use SoftDelete;

    protected $table = 'ads';
    protected $deleteTime = 'deleted_at';

    public function slot()
    {
        return $this->belongsTo(AdSlot::class, 'slot_id', 'id');
    }
}
