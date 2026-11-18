<?php
namespace app\common\model;

use think\Model;

class AiTask extends Model
{
    protected $table = 'ai_tasks';

    public function keyword()
    {
        return $this->belongsTo(AiKeyword::class, 'keyword_id');
    }

    public function channel()
    {
        return $this->belongsTo(AiChannel::class, 'channel_id');
    }

    public function template()
    {
        return $this->belongsTo(AiTemplate::class, 'template_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function schedule()
    {
        return $this->belongsTo(AiSchedule::class, 'schedule_id');
    }

    public function slot()
    {
        return $this->belongsTo(AiScheduleSlot::class, 'slot_id');
    }

    public static function getPending(int $limit = 5): \think\Collection
    {
        $now = date('Y-m-d H:i:s');
        return self::where('status', 'pending')
            ->where(function ($q) use ($now) {
                $q->where(function ($sub) use ($now) {
                    $sub->whereNull('generate_at')
                        ->where(function ($legacy) use ($now) {
                            $legacy->whereNull('scheduled_at')
                                ->whereOr('scheduled_at', '<=', $now);
                        });
                })->whereOr('generate_at', '<=', $now);
            })
            ->order('id', 'asc')
            ->limit($limit)
            ->select();
    }

    public static function getReadyToPublish(int $limit = 3): \think\Collection
    {
        $now = date('Y-m-d H:i:s');
        return self::where('status', 'completed')
            ->where(function ($q) use ($now) {
                $q->whereNull('publish_scheduled_at')
                    ->whereOr('publish_scheduled_at', '<=', $now);
            })
            ->order('publish_scheduled_at', 'asc')
            ->order('completed_at', 'asc')
            ->limit($limit)
            ->select();
    }

    public function markGenerating(): void
    {
        $this->status = 'generating';
        $this->save();
    }

    public function markCompleted(array $data): void
    {
        $this->status = 'completed';
        $this->title = $data['title'] ?? '';
        $this->content = $data['content'] ?? '';
        $this->markdown = $data['markdown'] ?? '';
        $this->summary = $data['summary'] ?? '';
        $this->tags = $data['tags'] ?? '';
        $this->seo_title = $data['seo_title'] ?? '';
        $this->seo_keywords = $data['seo_keywords'] ?? '';
        $this->seo_description = $data['seo_description'] ?? '';
        $this->input_tokens = $data['input_tokens'] ?? 0;
        $this->output_tokens = $data['output_tokens'] ?? 0;
        $this->cost_time = $data['cost_time'] ?? 0;
        $this->completed_at = date('Y-m-d H:i:s');
        $this->save();
    }

    public function markFailed(string $error): void
    {
        $this->retry_count = (int)$this->retry_count + 1;
        $this->status = $this->retry_count >= (int)$this->max_retry ? 'dead' : 'failed';
        $this->error_msg = $error;
        $this->save();
    }

    public function markPublished(int $articleId): void
    {
        $this->status = 'published';
        $this->article_id = $articleId;
        $this->published_at = $this->publish_scheduled_at ?: date('Y-m-d H:i:s');
        $this->save();
    }
}
