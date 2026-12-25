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

    /**
     * 搜索引擎蜘蛛专属服务端直出 HTML（配合 Nginx 按 UA 分流，普通访客仍走 Vue SPA）
     * GET /api/seo/render?path=/articles/7437
     */
    public function render()
    {
        $rawPath = (string)$this->request->get('path', '/');
        $path = '/' . ltrim(parse_url($rawPath, PHP_URL_PATH) ?: '/', '/');
        $siteUrl = rtrim((string)SystemConfig::getConfig('seo_site_url', 'https://www.kaiii.top'), '/');
        $siteName = (string)SystemConfig::getConfig('site_name', 'KaiBlog');
        $homeTitle = (string)SystemConfig::getConfig('seo_home_title', $siteName);
        $homeDesc = (string)SystemConfig::getConfig('seo_home_description', '');
        $homeKeywords = (string)SystemConfig::getConfig('seo_home_keywords', '');

        $title = $homeTitle;
        $description = $homeDesc;
        $keywords = $homeKeywords;
        $canonical = $siteUrl . ($path === '/' ? '/' : $path);
        $jsonLd = null;
        $bodyHtml = '';

        if (preg_match('#^/articles?/(\d+)$#', $path, $m)) {
            $article = Article::with(['category', 'admin', 'tags'])->where('id', (int)$m[1])->where('status', 1)->find();
            if (!$article) {
                return response('<!doctype html><html lang="zh-CN"><head><meta charset="utf-8"><title>404 - ' . htmlspecialchars($siteName) . '</title></head><body><h1>页面不存在</h1></body></html>', 404)
                    ->header(['Content-Type' => 'text/html; charset=utf-8']);
            }
            $tagNames = $article->tags ? $article->tags->column('name') : [];
            $title = ($article->seo_title ?: $article->title) . ' - ' . $siteName;
            $description = $article->seo_description ?: $article->summary ?: mb_substr(trim(strip_tags((string)$article->content)), 0, 160);
            $keywords = $article->seo_keywords ?: implode(',', $tagNames);
            $canonical = $siteUrl . '/articles/' . $article->id;
            $jsonLd = [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $article->title,
                'description' => $description,
                'datePublished' => $article->published_at,
                'dateModified' => $article->updated_at,
                'author' => ['@type' => 'Person', 'name' => $article->admin ? $article->admin->nickname : '站长'],
                'mainEntityOfPage' => $canonical,
                'keywords' => $keywords,
            ];
            $catName = $article->category ? htmlspecialchars((string)$article->category->name) : '文章';
            $bodyHtml = '<article>'
                . '<header><h1>' . htmlspecialchars((string)$article->title) . '</h1>'
                . '<p>分类：' . $catName . ' · 发布时间：' . htmlspecialchars((string)$article->published_at) . '</p></header>'
                . '<section>' . (string)$article->content . '</section>'
                . '</article>';
        } elseif (preg_match('#^/tutorials/(\d+)/chapter/(\d+)$#', $path, $m)) {
            $chapter = TutorialChapter::where('id', (int)$m[2])->where('status', 1)->find();
            $tutorial = Tutorial::where('id', (int)$m[1])->where('status', 1)->find();
            if ($chapter && $tutorial) {
                $title = ($chapter->seo_title ?: $chapter->title) . ' - ' . $tutorial->title . ' - ' . $siteName;
                $description = $chapter->seo_description ?: $chapter->summary ?: mb_substr(trim(strip_tags((string)$chapter->content)), 0, 160);
                $canonical = $siteUrl . '/tutorials/' . $tutorial->id . '/chapter/' . $chapter->id;
                $bodyHtml = '<article><h1>' . htmlspecialchars((string)$chapter->title) . '</h1>'
                    . '<p>所属教程：<a href="' . $siteUrl . '/tutorials/' . $tutorial->id . '">' . htmlspecialchars((string)$tutorial->title) . '</a></p>'
                    . '<section>' . (string)$chapter->content . '</section></article>';
            }
        } elseif (preg_match('#^/tutorials/(\d+)$#', $path, $m)) {
            $tutorial = Tutorial::where('id', (int)$m[1])->where('status', 1)->find();
            if ($tutorial) {
                $title = ($tutorial->seo_title ?: $tutorial->title) . ' - ' . $siteName;
                $description = $tutorial->seo_description ?: (string)$tutorial->description;
                $canonical = $siteUrl . '/tutorials/' . $tutorial->id;
                $chapters = TutorialChapter::where('tutorial_id', $tutorial->id)->where('status', 1)->order('sort', 'asc')->select();
                $listHtml = '<ul>';
                foreach ($chapters as $ch) {
                    $listHtml .= '<li><a href="' . $siteUrl . '/tutorials/' . $tutorial->id . '/chapter/' . $ch->id . '">' . htmlspecialchars((string)$ch->title) . '</a></li>';
                }
                $listHtml .= '</ul>';
                $bodyHtml = '<main><h1>' . htmlspecialchars((string)$tutorial->title) . '</h1><p>' . htmlspecialchars($description) . '</p>' . $listHtml . '</main>';
            }
        } elseif (preg_match('#^/categories/(\d+)$#', $path, $m)) {
            $cat = Category::where('id', (int)$m[1])->where('status', 1)->find();
            if ($cat) {
                $title = ($cat->seo_title ?: $cat->name) . ' - ' . $siteName;
                $description = $cat->seo_description ?: (string)$cat->description;
                $canonical = $siteUrl . '/categories/' . $cat->id;
                $articles = Article::where('category_id', $cat->id)->where('status', 1)->order('published_at', 'desc')->limit(30)->select();
                $listHtml = '<ul>';
                foreach ($articles as $a) {
                    $listHtml .= '<li><a href="' . $siteUrl . '/articles/' . $a->id . '">' . htmlspecialchars((string)$a->title) . '</a></li>';
                }
                $listHtml .= '</ul>';
                $bodyHtml = '<main><h1>' . htmlspecialchars((string)$cat->name) . '</h1><p>' . htmlspecialchars($description) . '</p>' . $listHtml . '</main>';
            }
        }

        if ($bodyHtml === '') {
            $articles = Article::where('status', 1)->order('published_at', 'desc')->limit(30)->select();
            $listHtml = '<ul>';
            foreach ($articles as $a) {
                $listHtml .= '<li><a href="' . $siteUrl . '/articles/' . $a->id . '">' . htmlspecialchars((string)$a->title) . '</a> - ' . htmlspecialchars(mb_substr((string)$a->summary, 0, 80)) . '</li>';
            }
            $listHtml .= '</ul>';
            $bodyHtml = '<main><h1>' . htmlspecialchars($homeTitle) . '</h1><p>' . htmlspecialchars($homeDesc) . '</p><h2>最新文章</h2>' . $listHtml . '</main>';
        }

        $categories = Category::where('status', 1)->order('sort', 'asc')->limit(12)->select();
        $navHtml = '<nav><a href="' . $siteUrl . '/">首页</a>';
        foreach ($categories as $c) {
            $navHtml .= ' | <a href="' . $siteUrl . '/categories/' . $c->id . '">' . htmlspecialchars((string)$c->name) . '</a>';
        }
        $navHtml .= '</nav>';

        $jsonLdTag = $jsonLd
            ? '<script type="application/ld+json">' . json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>'
            : '';

        $html = '<!doctype html><html lang="zh-CN"><head>'
            . '<meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>' . htmlspecialchars($title) . '</title>'
            . '<meta name="description" content="' . htmlspecialchars($description) . '">'
            . '<meta name="keywords" content="' . htmlspecialchars($keywords) . '">'
            . '<link rel="canonical" href="' . htmlspecialchars($canonical) . '">'
            . $jsonLdTag
            . '</head><body>'
            . '<header>' . $navHtml . '</header>'
            . $bodyHtml
            . '<footer><p>' . htmlspecialchars($siteName) . ' · <a href="' . $siteUrl . '/sitemap.xml">站点地图</a></p></footer>'
            . '</body></html>';

        return response($html, 200)->header([
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }
}
