<?php
namespace app\common\model;

use think\Model;

class AiTopicPool extends Model
{
    protected $table = 'ai_topic_pools';

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public static function getActive(): \think\Collection
    {
        return self::where('status', 1)->order('weight', 'desc')->order('id', 'asc')->select();
    }

    public function isEligibleOnDate(string $date): bool
    {
        if (empty($this->last_used_at)) {
            return true;
        }

        $cooldownDays = max(0, (int)$this->cooldown_days);
        if ($cooldownDays <= 0) {
            return true;
        }

        $nextAvailable = date('Y-m-d', strtotime($this->last_used_at . " +{$cooldownDays} day"));
        return $date >= $nextAvailable;
    }

    public function markUsed(?string $usedAt = null): void
    {
        $this->last_used_at = $usedAt ?: date('Y-m-d H:i:s');
        $this->save();
    }
}
