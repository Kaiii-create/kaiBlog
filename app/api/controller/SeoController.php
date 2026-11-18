<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\Article;
use app\common\model\Category;
use app\common\model\SystemConfig;
use app\common\model\Tutorial;
use app\common\model\TutorialChapter;
use app\common\service\SeoStaticService;
use app\common\trait_\ApiResponse;

class SeoController extends BaseController
{
    use ApiResponse;

    public function sitemap()
    {
        $xml = SeoStaticService::readStaticFile('sitemap.xml') ?: SeoStaticService::generateSitemapXml();

        return response($xml, 200)->header([
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function robots()
    {
        $txt = SeoStaticService::readStaticFile('robots.txt') ?: SeoStaticService::generateRobotsTxt();

        return response($txt, 200)->header([
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function info($type, $id = null)
    {
        $siteUrl = SystemConfig::getConfig('seo_site_url', '');
        $siteUrl = rtrim($siteUrl, '/');

        switch ($type) {
            case 'home':
                return $this->success([
                    'title' => SystemConfig::getConfig('seo_home_title', SystemConfig::getConfig('site_name', '博客')),
                    'description' => SystemConfig::getConfig('seo_home_description', ''),
                    'keywords' => SystemConfig::getConfig('seo_home_keywords', ''),
                    'og_image' => SystemConfig::getConfig('seo_og_image', ''),
                    'canonical_url' => $siteUrl . '/',
                ]);

            case 'article':
                $article = Article::with(['category', 'admin', 'tags'])->where('id', (int)$id)->where('status', 1)->find();
                if (!$article) {
                    return $this->error('文章不存在', 404);
                }
                $tagNames = $article->tags ? $article->tags->column('name') : [];
                return $this->success([
                    'title' => ($article->seo_title ?: $article->title) . ' - ' . SystemConfig::getConfig('site_name', ''),
                    'description' => $article->seo_description ?: $article->summary ?: mb_substr(strip_tags($article->content), 0, 160),
                    'keywords' => $article->seo_keywords ?: implode(',', $tagNames),
                    'og_title' => $article->seo_title ?: $article->title,
                    'og_description' => $article->seo_description ?: $article->summary ?: mb_substr(strip_tags($article->content), 0, 200),
                    'og_image' => $article->cover ?: SystemConfig::getConfig('seo_og_image', ''),
                    'og_type' => 'article',
                    'twitter_card' => $article->cover ? 'summary_large_image' : 'summary',
                    'canonical_url' => $siteUrl . '/articles/' . $article->id,
                    'json_ld' => [
                        '@context' => 'https://schema.org',
                        '@type' => 'Article',
                        'headline' => $article->title,
                        'description' => $article->summary ?: mb_substr(strip_tags($article->content), 0, 160),
                        'datePublished' => $article->published_at,
                        'dateModified' => $article->updated_at,
                        'author' => [
                            '@type' => 'Person',
                            'name' => $article->admin ? $article->admin->nickname : 'Admin',
                        ],
                        'publisher' => [
                            '@type' => 'Organization',
                            'name' => SystemConfig::getConfig('site_name', 'Blog'),
                            'logo' => ['@type' => 'ImageObject', 'url' => SystemConfig::getConfig('site_logo', '')],
                        ],
                        'image' => $article->cover ? [$article->cover] : [],
                        'mainEntityOfPage' => $siteUrl . '/articles/' . $article->id,
                        'articleSection' => $article->category ? $article->category->name : '',
                        'keywords' => implode(',', $tagNames),
                    ],
                ]);

            case 'category':
                $category = Category::where('id', (int)$id)->where('status', 1)->find();
                if (!$category) {
                    return $this->error('栏目不存在', 404);
                }
                return $this->success([
                    'title' => $category->seo_title ?: $category->name,
                    'description' => $category->seo_description ?: $category->description,
                    'keywords' => $category->seo_keywords ?: '',
                    'og_image' => $category->cover ?: SystemConfig::getConfig('seo_og_image', ''),
                    'canonical_url' => $siteUrl . '/categories/' . $category->id,
                    'json_ld' => [
                        '@context' => 'https://schema.org',
                        '@type' => 'CollectionPage',
                        'name' => $category->name,
                        'description' => $category->description,
                    ],
                ]);

            case 'chapter':
                $chapter = TutorialChapter::where('id', $id)->where('status', 1)->find();
                if (!$chapter) {
                    return $this->error('章节不存在', 404);
                }
                $tutorial = Tutorial::where('id', $chapter->tutorial_id)->find();
                $chapterTitle = $chapter->seo_title ?: $chapter->title;
                $fullTitle = $tutorial ? ($chapterTitle . ' - ' . $tutorial->title) : $chapterTitle;
                return $this->success([
                    'title' => $fullTitle,
                    'description' => $chapter->seo_description ?: $chapter->summary ?: mb_substr(strip_tags($chapter->content ?? ''), 0, 160),
                    'keywords' => $chapter->seo_keywords ?: ($tutorial->seo_keywords ?? ''),
                    'og_image' => $tutorial->cover ?? SystemConfig::getConfig('seo_og_image', ''),
                    'canonical_url' => $siteUrl . '/tutorials/' . ($tutorial->id ?? 0) . '/chapter/' . $chapter->id,
                    'json_ld' => [
                        '@context' => 'https://schema.org',
                        '@type' => 'TechArticle',
                        'headline' => $chapter->title,
                        'isPartOf' => [
                            '@type' => 'Course',
                            'name' => $tutorial->title ?? '',
                        ],
                        'datePublished' => $chapter->published_at,
                        'dateModified' => $chapter->updated_at,
                    ],
                ]);

            case 'tutorial':
                $tutorial = Tutorial::where('id', (int)$id)->where('status', 1)->find();
                if (!$tutorial) {
                    return $this->error('教程不存在', 404);
                }
                return $this->success([
                    'title' => $tutorial->seo_title ?: $tutorial->title,
                    'description' => $tutorial->seo_description ?: $tutorial->description,
                    'keywords' => $tutorial->seo_keywords ?: '',
                    'og_image' => $tutorial->cover ?: SystemConfig::getConfig('seo_og_image', ''),
                    'canonical_url' => $siteUrl . '/tutorials/' . $tutorial->id,
                    'json_ld' => [
                        '@context' => 'https://schema.org',
                        '@type' => 'Course',
                        'name' => $tutorial->title,
                        'description' => $tutorial->description,
                        'provider' => ['@type' => 'Organization', 'name' => SystemConfig::getConfig('site_name', 'Blog')],
                    ],
                ]);

            default:
                return $this->error('类型不支持');
        }
    }
}
