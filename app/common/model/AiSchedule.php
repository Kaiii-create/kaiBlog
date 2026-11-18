<?php
namespace app\common\model;

use think\Model;

class AiSchedule extends Model
{
    protected $table = 'ai_schedules';

    public static function getActive(): \think\Collection
    {
        return self::where('status', 1)->order('id', 'asc')->select();
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function template()
    {
        return $this->belongsTo(AiTemplate::class, 'template_id');
    }

    public function channel()
    {
        return $this->belongsTo(AiChannel::class, 'channel_id');
    }

    public function slots()
    {
        return $this->hasMany(AiScheduleSlot::class, 'schedule_id');
    }

    public function recordRun(): void
    {
        $this->last_run_at = date('Y-m-d H:i:s');
        $this->run_count = (int)$this->run_count + 1;
        $this->save();
    }

    public function getKeywordIds(): array
    {
        $raw = $this->keyword_ids;
        if (!$raw) {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map('intval', $decoded)));
        }

        return array_values(array_filter(array_map('intval', explode(',', (string)$raw))));
    }

    public function getTopicPoolIds(): array
    {
        $raw = $this->topic_pool_ids;
        if (!$raw) {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map('intval', $decoded)));
        }

        return array_values(array_filter(array_map('intval', explode(',', (string)$raw))));
    }

    public function getWeekdays(): array
    {
        $raw = (string)($this->weekdays ?: '1,2,3,4,5,6,7');
        return array_values(array_filter(array_map('intval', explode(',', $raw))));
    }

    public function shouldRunOnDate(string $date): bool
    {
        if ($this->date_start && $date < $this->date_start) {
            return false;
        }

        if ($this->date_end && $date > $this->date_end) {
            return false;
        }

        $weekday = (int)date('N', strtotime($date));
        return in_array($weekday, $this->getWeekdays(), true);
    }

    public function getDailyCount(): int
    {
        if ($this->usesTopicPool()) {
            return max(1, $this->getDailyTopicPickCount() * $this->getArticlesPerTopic());
        }
        return max(1, (int)$this->daily_count);
    }

    public function getDailyTopicPickCount(): int
    {
        return max(1, (int)($this->daily_topic_pick_count ?: 1));
    }

    public function getArticlesPerTopic(): int
    {
        return max(1, (int)($this->articles_per_topic ?: 1));
    }

    public function usesTopicPool(): bool
    {
        if (!empty($this->getTopicPoolIds())) {
            return true;
        }

        // New schedules default to topic-pool mode when no explicit legacy keyword pool is set.
        return empty($this->getKeywordIds());
    }

    public function getTimeStart(): string
    {
        return $this->time_start ?: '08:00:00';
    }

    public function getTimeEnd(): string
    {
        return $this->time_end ?: '20:00:00';
    }

    public function getMinGapMinutes(): int
    {
        return max(1, (int)$this->min_gap_minutes);
    }

    public function getGenerateLeadMinutes(): int
    {
        return max(0, (int)$this->generate_lead_minutes);
    }

    public function markPlanned(string $date): void
    {
        $this->last_plan_date = $date;
        $this->save();
    }
}
