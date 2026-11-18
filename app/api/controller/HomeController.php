<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\Article;
use app\common\model\Category;
use app\common\model\Tutorial;
use app\common\trait_\ApiResponse;
use think\facade\Cache;

class HomeController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $cacheKey = 'api:home:payload:v1';
        $cached = $this->getCache($cacheKey);
        if (is_array($cached) && !empty($cached)) {
            return $this->success($cached);
        }

        $articleCategoryIds = Category::where('content_type', 'article')
            ->where('status', 1)
            ->column('id');

        $articles = Article::with(['category', 'admin', 'tags'])
            ->where('status', 1)
            ->whereIn('category_id', $articleCategoryIds ?: [0])
            ->order('is_top', 'desc')
            ->order('published_at', 'desc')
            ->limit(12)
            ->select()
            ->toArray();

        $tutorials = Tutorial::with(['category'])
            ->where('status', 1)
            ->order('sort', 'asc')
            ->order('id', 'desc')
            ->limit(6)
            ->select()
            ->toArray();

        $articleCategories = Category::withCount(['articles', 'tutorials'])
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where('content_type', 'article')
            ->order('parent_id', 'asc')
            ->order('nav_sort', 'asc')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $tutorialCategories = Category::withCount(['articles', 'tutorials'])
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where('content_type', 'tutorial')
            ->order('parent_id', 'asc')
            ->order('nav_sort', 'asc')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $topArticles = array_values(array_slice(array_filter($articles, function ($item) {
            return (int)($item['is_top'] ?? 0) === 1;
        }), 0, 3));

        $recommendArticles = array_values(array_slice(array_filter($articles, function ($item) {
            return (int)($item['is_recommend'] ?? 0) === 1;
        }), 0, 4));

        $payload = [
            'top_articles' => !empty($topArticles) ? $topArticles : array_slice($articles, 0, 3),
            'latest_articles' => array_slice($articles, 0, 6),
            'recommend_articles' => !empty($recommendArticles) ? $recommendArticles : array_slice($articles, 0, 4),
            'article_categories' => $this->buildTree($articleCategories),
            'tutorial_categories' => $this->buildTree($tutorialCategories),
            'hot_tags' => array_slice($this->extractTagsFromArticles($articles), 0, 12),
            'tutorials' => $tutorials,
        ];

        $this->setCache($cacheKey, $payload, 120);

        return $this->success($payload);
    }

    private function getCache(string $key)
    {
        try {
            return Cache::store('redis')->get($key);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function setCache(string $key, array $value, int $ttl): void
    {
        try {
            Cache::store('redis')->set($key, $value, $ttl);
        } catch (\Throwable $e) {
        }
    }

    private function extractTagsFromArticles(array $articles): array
    {
        $tagMap = [];

        foreach ($articles as $article) {
            $tags = isset($article['tags']) && is_array($article['tags']) ? $article['tags'] : [];
            foreach ($tags as $tag) {
                $id = $tag['id'] ?? null;
                if (!$id) {
                    continue;
                }

                if (!isset($tagMap[$id])) {
                    $tagMap[$id] = [
                        'id' => $id,
                        'name' => $tag['name'] ?? (string)$id,
                        'color' => $tag['color'] ?? null,
                        'article_count' => 0,
                    ];
                }

                $tagMap[$id]['article_count']++;
            }
        }

        $tags = array_values($tagMap);
        usort($tags, function ($left, $right) {
            return (int)$right['article_count'] <=> (int)$left['article_count'];
        });

        return $tags;
    }

    private function buildTree(array $items, int $parentId = 0): array
    {
        $tree = [];
        foreach ($items as $item) {
            if ((int)$item['parent_id'] === $parentId) {
                $children = $this->buildTree($items, (int)$item['id']);
                if ($children) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }

        return $tree;
    }
}
