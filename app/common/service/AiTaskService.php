<?php
namespace app\common\service;

use app\common\model\AiChannel;
use app\common\model\AiLog;
use app\common\model\AiTask;
use app\common\model\AiTemplate;
use app\common\model\Article;
use app\common\model\ArticleTag;
use app\common\model\Category;
use app\common\model\Tag;
use think\facade\Db;

class AiTaskService
{
    public static function executeTask(AiTask $task): array
    {
        // 原子领取任务，避免重复点击或定时任务与后台操作并发执行同一任务。
        $claimed = self::claimTask($task);
        if (!$claimed) {
            throw new \RuntimeException('任务正在执行，请勿重复点击');
        }

        try {
            // 优先使用任务原先绑定的渠道；如果该渠道已关闭、额度用完或不存在，
            // 自动回退到其他可用渠道，避免旧任务被永久绑定到失效渠道。
            $channel = $task->channel_id
                ? AiChannel::getAvailableById((int)$task->channel_id)
                : null;

            if (!$channel) {
                $channel = AiChannel::getAvailable();
            }

            if (!$channel) {
                throw new \Exception('没有可用的 AI 渠道或渠道额度已用完');
            }

            $template = $task->template_id
                ? AiTemplate::find($task->template_id)
                : AiTemplate::where('status', 1)->order('id', 'asc')->find();

            $category = $task->category_id ? Category::find($task->category_id) : null;
            $keywordModel = $task->keyword;
            $keyword = $keywordModel ? $keywordModel->keyword : '技术文章';
            $topic = $keywordModel && !empty($keywordModel->source_topic) ? $keywordModel->source_topic : $keyword;

            $vars = [
                'keyword' => $keyword,
                'topic' => $topic,
                'title_seed' => $keyword,
                'category' => $category ? $category->name : '未分类',
                'style' => '技术博客',
            ];

            $prompt = $template
                ? $template->render($vars)
                : "请围绕「{$keyword}」写一篇技术文章，并返回 JSON 格式结果。";
            $systemPrompt = $template ? $template->system_prompt : null;

            $task->prompt = $prompt;
            $task->channel_id = $channel->id;
            $task->save();

            $result = AiService::generate($channel, $prompt, $systemPrompt);
            $task->markCompleted($result);

            AiLog::log($task->id, $channel->id, 'generate', [
                'input_tokens' => $result['input_tokens'] ?? 0,
                'output_tokens' => $result['output_tokens'] ?? 0,
                'cost_time' => $result['cost_time'] ?? 0,
                'status' => 'success',
            ]);

            if ($task->slot_id && $task->slot) {
                $task->slot->status = 'generated';
                $task->slot->save();
            }

            if ($task->keyword_id && $task->keyword) {
                $task->keyword->markGenerated();
            }

            return [
                'task_id' => $task->id,
                'status' => 'completed',
                'title' => $result['title'] ?? '',
            ];
        } catch (\Throwable $e) {
            $task->markFailed($e->getMessage());

            AiLog::log($task->id, $task->channel_id, 'error', [
                'status' => 'failed',
                'error_msg' => $e->getMessage(),
            ]);

            if ($task->slot_id && $task->slot) {
                $task->slot->status = 'failed';
                $task->slot->error_msg = $e->getMessage();
                $task->slot->save();
            }

            throw $e;
        }
    }

    /**
     * 原子领取任务，防止重复点击造成同一任务并发调用 AI 接口。
     */
    private static function claimTask(AiTask $task): bool
    {
        $now = date('Y-m-d H:i:s');
        $staleBefore = date('Y-m-d H:i:s', time() - 10 * 60);

        $query = AiTask::where('id', (int)$task->id)
            ->where(function ($q) use ($staleBefore) {
                $q->whereIn('status', ['pending', 'failed', 'dead'])
                    ->whereOr(function ($stale) use ($staleBefore) {
                        $stale->where('status', 'generating')
                            ->where('updated_at', '<=', $staleBefore);
                    });
            });

        $affected = $query->update([
            'status' => 'generating',
            'error_msg' => null,
            'updated_at' => $now,
        ]);

        if ((int)$affected !== 1) {
            return false;
        }

        // 让后续逻辑使用数据库中刚刚领取到的最新状态。
        $task->status = 'generating';
        $task->error_msg = null;
        return true;
    }

    public static function publishTask(AiTask $task): array
    {
        try {
            $tags = array_filter(array_map('trim', explode(',', (string)($task->tags ?? ''))));
            $result = Db::transaction(function () use ($task, $tags) {
                $lockedTask = AiTask::lock(true)->find($task->id);
                if (!$lockedTask) {
                    throw new \Exception('AI task not found');
                }

                $publishedAt = $lockedTask->publish_scheduled_at ?: date('Y-m-d H:i:s');

                if ($lockedTask->article_id) {
                    $existingArticle = Article::find($lockedTask->article_id);
                    if ($existingArticle) {
                        if ((string)$lockedTask->status !== 'published') {
                            $lockedTask->markPublished((int)$existingArticle->id);
                        }
                        self::markSlotPublished($lockedTask);
                        return [
                            'task_id' => $lockedTask->id,
                            'article_id' => $existingArticle->id,
                            'title' => $existingArticle->title,
                        ];
                    }
                }

                $duplicateArticle = Article::where('title', $lockedTask->title)
                    ->where('category_id', $lockedTask->category_id)
                    ->where('published_at', $publishedAt)
                    ->order('id', 'asc')
                    ->find();
                if ($duplicateArticle) {
                    self::syncArticleTags($duplicateArticle, $tags);
                    $lockedTask->markPublished((int)$duplicateArticle->id);
                    self::markSlotPublished($lockedTask);
                    self::incrementKeywordPublishedCount($lockedTask);
                    return [
                        'task_id' => $lockedTask->id,
                        'article_id' => $duplicateArticle->id,
                        'title' => $duplicateArticle->title,
                    ];
                }

                $articleAssets = ArticleCoverService::prepareArticleAssets((string)$lockedTask->title, (string)$lockedTask->content);

                $article = Article::create([
                    'category_id' => $lockedTask->category_id,
                    'admin_id' => 1,
                    'title' => $lockedTask->title,
                    'content' => $articleAssets['content'] ?? $lockedTask->content,
                    'markdown' => $lockedTask->markdown,
                    'summary' => $lockedTask->summary,
                    'status' => 1,
                    'cover' => $articleAssets['cover'] ?? '',
                    'seo_title' => $lockedTask->seo_title,
                    'seo_keywords' => $lockedTask->seo_keywords,
                    'seo_description' => $lockedTask->seo_description,
                    'published_at' => $publishedAt,
                ]);

                self::syncArticleTags($article, $tags);

                $lockedTask->markPublished((int)$article->id);
                self::markSlotPublished($lockedTask);
                self::incrementKeywordPublishedCount($lockedTask);

                return [
                    'task_id' => $lockedTask->id,
                    'article_id' => $article->id,
                    'title' => $article->title,
                ];
            });

            AiLog::log($task->id, $task->channel_id, 'publish', [
                'status' => 'success',
                'extra' => ['article_id' => $result['article_id']],
            ]);

            return $result;
        } catch (\Exception $e) {
            AiLog::log($task->id, $task->channel_id, 'publish', [
                'status' => 'failed',
                'error_msg' => $e->getMessage(),
            ]);

            if ($task->slot_id && $task->slot) {
                $task->slot->status = 'failed';
                $task->slot->error_msg = $e->getMessage();
                $task->slot->save();
            }

            throw $e;
        }
    }

    private static function syncArticleTags(Article $article, array $tags): void
    {
        foreach ($tags as $tagName) {
            $tagName = trim((string)$tagName);
            if ($tagName === '') {
                continue;
            }

            $tag = self::findOrCreateTag($tagName);
            $exists = ArticleTag::where('article_id', $article->id)
                ->where('tag_id', $tag->id)
                ->find();
            if (!$exists) {
                ArticleTag::create(['article_id' => $article->id, 'tag_id' => $tag->id]);
            }
            $tag->article_count = ArticleTag::where('tag_id', $tag->id)->count();
            $tag->save();
        }
    }

    private static function findOrCreateTag(string $tagName): Tag
    {
        $slug = self::normalizeTagSlug($tagName);
        $tag = Tag::where('name', $tagName)->find();
        if (!$tag) {
            $tag = Tag::where('slug', $slug)->find();
        }
        if (!$tag) {
            $tag = Tag::create(['name' => $tagName, 'slug' => $slug]);
        }
        return $tag;
    }

    private static function normalizeTagSlug(string $tagName): string
    {
        $slug = trim($tagName);
        if (function_exists('mb_strtolower')) {
            $slug = mb_strtolower($slug, 'UTF-8');
        } else {
            $slug = strtolower($slug);
        }
        return $slug;
    }

    private static function markSlotPublished(AiTask $task): void
    {
        if ($task->slot_id && $task->slot) {
            $task->slot->status = 'published';
            $task->slot->task_id = $task->id;
            $task->slot->error_msg = null;
            $task->slot->save();
        }
    }

    private static function incrementKeywordPublishedCount(AiTask $task): void
    {
        if ($task->keyword_id && $task->keyword) {
            $keyword = $task->keyword;
            $keyword->published_count = max((int)$keyword->published_count, 0) + 1;
            $keyword->save();
        }
    }
}
