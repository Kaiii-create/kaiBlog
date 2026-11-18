<?php
namespace app\common\service;

use app\common\model\AiKeyword;
use app\common\model\AiSchedule;
use app\common\model\AiScheduleSlot;
use app\common\model\AiTask;
use app\common\model\AiChannel;
use app\common\model\AiTopicPool;

class AiSchedulerService
{
    public static function run(?callable $logger = null): array
    {
        $stats = [
            'planned_slots' => 0,
            'created_tasks' => 0,
            'generated_tasks' => 0,
            'published_tasks' => 0,
            'failed_tasks' => 0,
        ];

        $today = date('Y-m-d');
        foreach (AiSchedule::getActive() as $schedule) {
            if (!$schedule->shouldRunOnDate($today)) {
                continue;
            }
            $stats['planned_slots'] += self::planForDate($schedule, $today, $logger);
            $schedule->recordRun();
        }

        $stats['created_tasks'] += self::createDueTasks($logger);

        foreach (AiTask::getPending(10) as $task) {
            try {
                AiTaskService::executeTask($task);
                $stats['generated_tasks']++;
                self::log($logger, "generated task #{$task->id}");
            } catch (\Exception $e) {
                $stats['failed_tasks']++;
                self::log($logger, "generate failed task #{$task->id}: {$e->getMessage()}");
            }
        }

        foreach (AiTask::getReadyToPublish(10) as $task) {
            $schedule = $task->schedule;
            if ($schedule && (int)$schedule->auto_publish !== 1) {
                continue;
            }
            try {
                AiTaskService::publishTask($task);
                $stats['published_tasks']++;
                self::log($logger, "published task #{$task->id}");
            } catch (\Exception $e) {
                $stats['failed_tasks']++;
                self::log($logger, "publish failed task #{$task->id}: {$e->getMessage()}");
            }
        }

        return $stats;
    }

    public static function planForDate(AiSchedule $schedule, string $date, ?callable $logger = null): int
    {
        if (!$schedule->shouldRunOnDate($date)) {
            return 0;
        }

        $existing = AiScheduleSlot::where('schedule_id', $schedule->id)
            ->where('plan_date', $date)
            ->count();
        if ($existing >= $schedule->getDailyCount()) {
            return 0;
        }

        $slotsNeeded = $schedule->getDailyCount() - $existing;
        $slotKeywordIds = $schedule->usesTopicPool()
            ? self::buildTopicPoolKeywordIds($schedule, $date)
            : self::buildKeywordSlots($schedule, $slotsNeeded);

        if (empty($slotKeywordIds)) {
            self::log(
                $logger,
                $schedule->usesTopicPool()
                    ? "schedule #{$schedule->id} skipped: no eligible topic pool items"
                    : "schedule #{$schedule->id} skipped: no eligible keywords"
            );
            return 0;
        }

        $publishTimes = self::generatePublishTimes(
            $date,
            $schedule->getTimeStart(),
            $schedule->getTimeEnd(),
            $schedule->getDailyCount(),
            $schedule->getMinGapMinutes(),
            (string)($schedule->publish_mode ?: 'random')
        );

        $existingPublishTimes = AiScheduleSlot::where('schedule_id', $schedule->id)
            ->where('plan_date', $date)
            ->column('publish_at');
        $existingMap = array_flip($existingPublishTimes);

        $created = 0;
        $slotKeywordIds = array_values($slotKeywordIds);
        foreach ($publishTimes as $index => $publishAt) {
            if (isset($existingMap[$publishAt])) {
                continue;
            }

            $keywordId = $slotKeywordIds[$created] ?? null;
            if (!$keywordId) {
                break;
            }

            $generateAt = date('Y-m-d H:i:s', strtotime($publishAt) - ($schedule->getGenerateLeadMinutes() * 60));
            AiScheduleSlot::create([
                'schedule_id' => $schedule->id,
                'keyword_id' => $keywordId,
                'plan_date' => $date,
                'generate_at' => $generateAt,
                'publish_at' => $publishAt,
                'status' => 'planned',
            ]);
            $created++;
            if ($created >= $slotsNeeded) {
                break;
            }
        }

        if ($created > 0) {
            $schedule->markPlanned($date);
            self::log($logger, "schedule #{$schedule->id} planned {$created} slots");
        }

        return $created;
    }

    public static function createDueTasks(?callable $logger = null): int
    {
        $now = date('Y-m-d H:i:s');
        $slots = AiScheduleSlot::with(['schedule'])
            ->where('status', 'planned')
            ->where('generate_at', '<=', $now)
            ->order('generate_at', 'asc')
            ->limit(20)
            ->select();

        $created = 0;
        foreach ($slots as $slot) {
            $schedule = $slot->schedule;
            if (!$schedule) {
                $slot->status = 'failed';
                $slot->error_msg = 'schedule missing';
                $slot->save();
                continue;
            }

            $keyword = $slot->keyword ?: AiKeyword::find($slot->keyword_id);
            if (!$keyword) {
                $slot->status = 'failed';
                $slot->error_msg = 'keyword missing';
                $slot->save();
                continue;
            }

            $task = AiTask::create([
                'keyword_id' => $keyword->id,
                'channel_id' => $schedule->channel_id ?: $keyword->channel_id,
                'template_id' => $schedule->template_id ?: $keyword->template_id,
                'category_id' => $schedule->category_id ?: $keyword->category_id,
                'schedule_id' => $schedule->id,
                'slot_id' => $slot->id,
                'status' => 'pending',
                'scheduled_at' => $slot->generate_at,
                'generate_at' => $slot->generate_at,
                'publish_scheduled_at' => $slot->publish_at,
            ]);

            $slot->task_id = $task->id;
            $slot->status = 'task_created';
            $slot->save();

            $created++;
            self::log($logger, "slot #{$slot->id} created task #{$task->id}");
        }

        return $created;
    }

    private static function buildKeywordSlots(AiSchedule $schedule, int $slotsNeeded): array
    {
        $query = AiKeyword::where('status', 1);
        $keywordIds = $schedule->getKeywordIds();
        if (!empty($keywordIds)) {
            $query->whereIn('id', $keywordIds);
        } elseif ($schedule->category_id) {
            $query->where('category_id', $schedule->category_id);
        }

        $keywords = $query->select();
        $pool = [];
        foreach ($keywords as $keyword) {
            $queued = AiTask::where('keyword_id', $keyword->id)
                ->whereIn('status', ['pending', 'generating', 'failed'])
                ->count();
            $remaining = max(0, (int)$keyword->article_count - (int)$keyword->generated_count - $queued);
            if ($remaining > 0) {
                $pool[(int)$keyword->id] = $remaining;
            }
        }

        $keywordIds = [];
        while (count($keywordIds) < $slotsNeeded) {
            $pickedId = self::pickKeywordId($pool);
            if (!$pickedId) {
                break;
            }
            $keywordIds[] = $pickedId;
        }
        return $keywordIds;
    }

    private static function pickKeywordId(array &$pool): ?int
    {
        $available = array_keys(array_filter($pool, static fn ($count) => $count > 0));
        if (empty($available)) {
            return null;
        }

        $picked = $available[array_rand($available)];
        $pool[$picked]--;
        return (int)$picked;
    }

    private static function buildTopicPoolKeywordIds(AiSchedule $schedule, string $date): array
    {
        $topicIds = $schedule->getTopicPoolIds();
        $query = AiTopicPool::where('status', 1);
        if (!empty($topicIds)) {
            $query->whereIn('id', $topicIds);
        }

        $topics = $query->order('weight', 'desc')->order('id', 'asc')->select();
        $eligibleTopics = [];
        foreach ($topics as $topic) {
            if ($topic->isEligibleOnDate($date)) {
                $eligibleTopics[] = $topic;
            }
        }

        if (empty($eligibleTopics)) {
            return [];
        }

        $pickedTopics = self::pickTopics($eligibleTopics, $schedule->getDailyTopicPickCount());
        if (empty($pickedTopics)) {
            return [];
        }

        $keywordIds = [];
        foreach ($pickedTopics as $topic) {
            $titles = self::generateTopicTitles($schedule, $topic, $schedule->getArticlesPerTopic());
            foreach ($titles as $index => $title) {
                $keyword = AiKeyword::create([
                    'keyword' => $title,
                    'source_topic' => $topic->keyword,
                    'topic_pool_id' => $topic->id,
                    'variant_index' => $index + 1,
                    'variant_total' => count($titles),
                    'category_id' => $schedule->category_id ?: $topic->category_id,
                    'template_id' => $schedule->template_id,
                    'channel_id' => $schedule->channel_id,
                    'article_count' => 1,
                    'generated_count' => 0,
                    'published_count' => 0,
                    'status' => 1,
                ]);
                $keywordIds[] = (int)$keyword->id;
            }
            $topic->markUsed("{$date} " . date('H:i:s'));
        }

        return $keywordIds;
    }

    private static function pickTopics(array $topics, int $pickCount): array
    {
        $picked = [];
        $pool = array_values($topics);
        $pickCount = min($pickCount, count($pool));

        while (count($picked) < $pickCount && !empty($pool)) {
            $weightSum = 0;
            foreach ($pool as $topic) {
                $weightSum += max(1, (int)$topic->weight);
            }

            $random = random_int(1, max(1, $weightSum));
            $cursor = 0;
            $pickedIndex = 0;
            foreach ($pool as $index => $topic) {
                $cursor += max(1, (int)$topic->weight);
                if ($random <= $cursor) {
                    $pickedIndex = $index;
                    break;
                }
            }

            $picked[] = $pool[$pickedIndex];
            array_splice($pool, $pickedIndex, 1);
        }

        return $picked;
    }

    private static function generateTopicTitles(AiSchedule $schedule, AiTopicPool $topic, int $count): array
    {
        $count = max(1, $count);
        $channel = null;
        if ($schedule->channel_id) {
            $channel = AiChannel::getAvailableById((int)$schedule->channel_id);
        }
        if (!$channel) {
            $channel = AiChannel::getAvailable();
        }

        if (!$channel) {
            return self::fallbackTitles($topic->keyword, $count);
        }

        $prompt = "请围绕主题“{$topic->keyword}”生成 {$count} 个中文技术文章标题。\n"
            . "要求：\n"
            . "1. 每个标题角度不同，适合技术博客发布。\n"
            . "2. 标题聚焦开发、实战、优化、架构、排障、趋势、案例等不同方向。\n"
            . "3. 不要重复，不要编号，不要解释，不要 Markdown。\n"
            . "4. 只返回 JSON 数组，例如：[\"标题1\",\"标题2\"]。";

        try {
            $result = AiService::generateText(
                $channel,
                $prompt,
                '你是技术内容编辑，擅长为开发者生成清晰、不重复、有信息量的中文标题。'
            );
            $titles = self::parseTitleList($result['content'] ?? '', $count);
            if (!empty($titles)) {
                if (count($titles) < $count) {
                    $titles = array_merge($titles, self::fallbackTitles($topic->keyword, $count - count($titles)));
                    $titles = array_values(array_unique($titles));
                }
                return array_slice($titles, 0, $count);
            }
        } catch (\Throwable $e) {
        }

        return self::fallbackTitles($topic->keyword, $count);
    }

    private static function parseTitleList(string $content, int $expectedCount): array
    {
        $content = trim($content);
        if ($content === '') {
            return [];
        }

        $jsonStr = $content;
        if (preg_match('/```(?:json)?\s*\n?(.*?)\n?```/s', $content, $matches)) {
            $jsonStr = $matches[1];
        }

        $titles = [];
        $parsed = json_decode(trim($jsonStr), true);
        if (is_array($parsed)) {
            foreach ($parsed as $item) {
                $title = self::cleanTitle((string)$item);
                if ($title !== '') {
                    $titles[] = $title;
                }
            }
        }

        if (empty($titles)) {
            $lines = preg_split('/\r\n|\r|\n/', $content);
            foreach ($lines as $line) {
                $title = self::cleanTitle($line);
                if ($title !== '') {
                    $titles[] = $title;
                }
            }
        }

        $titles = array_values(array_unique($titles));
        return array_slice($titles, 0, $expectedCount);
    }

    private static function cleanTitle(string $title): string
    {
        $title = trim($title);
        $title = trim($title, "\"' \t\n\r\0\x0B");
        $title = preg_replace('/^\d+[\.\、\-\)]\s*/u', '', $title);
        $title = preg_replace('/^[\-\*\•]\s*/u', '', $title);
        $title = trim((string)$title);
        return mb_strlen($title) >= 4 ? $title : '';
    }

    private static function fallbackTitles(string $topic, int $count): array
    {
        $patterns = [
            '%s开发实战指南',
            '%s性能优化思路',
            '%s高并发场景解析',
            '%s常见问题与排查',
            '%s架构设计实践',
            '%s最佳实践总结',
            '%s入门到落地',
            '%s企业应用案例',
            '%s进阶技巧盘点',
            '%s趋势与应用观察',
        ];

        $titles = [];
        for ($i = 0; $i < $count; $i++) {
            $titles[] = sprintf($patterns[$i % count($patterns)], $topic);
        }

        return $titles;
    }

    private static function generatePublishTimes(string $date, string $timeStart, string $timeEnd, int $count, int $minGapMinutes, string $mode = 'random'): array
    {
        $startTs = strtotime("{$date} {$timeStart}");
        $endTs = strtotime("{$date} {$timeEnd}");
        if ($endTs <= $startTs) {
            $endTs = strtotime("{$date} 23:59:59");
        }

        if ($mode === 'even') {
            $times = [];
            $span = max(1, $endTs - $startTs);
            $step = (int)floor($span / max(1, $count));
            for ($i = 0; $i < $count; $i++) {
                $base = $startTs + ($step * $i);
                $jitter = min(max(60, (int)floor($step / 4)), 900);
                $candidate = min($endTs, max($startTs, $base + random_int(0, $jitter)));
                $times[] = $candidate;
            }
            sort($times);
            return array_map(static fn ($ts) => date('Y-m-d H:i:s', $ts), $times);
        }

        $times = [];
        $attempts = 0;
        $maxAttempts = 200;
        $minGap = max(1, $minGapMinutes) * 60;

        while (count($times) < $count && $attempts < $maxAttempts) {
            $attempts++;
            $candidate = random_int($startTs, $endTs);
            $ok = true;
            foreach ($times as $ts) {
                if (abs($candidate - $ts) < $minGap) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $times[] = $candidate;
            }
        }

        if (count($times) < $count) {
            $slotSpan = max($minGap, (int)floor(($endTs - $startTs) / max(1, $count)));
            $times = [];
            for ($i = 0; $i < $count; $i++) {
                $base = $startTs + ($slotSpan * $i);
                $jitter = min((int)floor($slotSpan / 3), 1800);
                $candidate = min($endTs, max($startTs, $base + random_int(0, max(1, $jitter))));
                $times[] = $candidate;
            }
        }

        sort($times);
        return array_map(static fn ($ts) => date('Y-m-d H:i:s', $ts), $times);
    }

    private static function log(?callable $logger, string $message): void
    {
        if ($logger) {
            $logger($message);
        }
    }
}
