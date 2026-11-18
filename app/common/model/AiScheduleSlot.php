<?php
namespace app\common\model;

use think\Model;

class AiScheduleSlot extends Model
{
    protected $table = 'ai_schedule_slots';

    public function schedule()
    {
        return $this->belongsTo(AiSchedule::class, 'schedule_id');
    }

    public function keyword()
    {
        return $this->belongsTo(AiKeyword::class, 'keyword_id');
    }

    public function task()
    {
        return $this->belongsTo(AiTask::class, 'task_id');
    }
}
