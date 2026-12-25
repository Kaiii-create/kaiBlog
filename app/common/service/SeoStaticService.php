<?php
namespace app\common\service;

use app\common\model\Article;
use app\common\model\Category;
use app\common\model\SystemConfig;
use app\common\model\Tutorial;
use app\common\model\TutorialChapter;

class SeoStaticService
{
    public static function generateSitemapXml(): string
    {
        $siteUrl = self::siteUrl();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $xml .= self::url($siteUrl . '/', '1.0', 'daily');

        $articles = Article::where('status', 1)
            ->where('published_at', '>', '2020-01-01')
            ->order('published_at', 'desc')
            ->select();
        foreach ($articles as $article) {
            $xml .= self::url(
                $siteUrl . '/articles/' . $article->id,
                '0.8',
                'weekly',
                $article->updated_at
            );
        }

        $tutorials = Tutorial::where('status', 1)->select();
        foreach ($tutorials as $tutorial) {
            $xml .= self::url(
                $siteUrl . '/tutorials/' . $tutorial->id,
                '0.7',
                'weekly',
                $tutorial->updated_at
            );

            $chapters = TutorialChapter::where('tutorial_id', $tutorial->id)
                ->where('status', 1)
                ->where('content', '<>', '')
                ->select();
            foreach ($chapters as $chapter) {
                $xml .= self::url(
                    $siteUrl . '/tutorials/' . $tutorial->id . '/chapter/' . $chapter->id,
                    '0.6',
                    'monthly',
                    $chapter->updated_at
                );
            }
        }

        $categories = Category::where('status', 1)->select();
        foreach ($categories as $category) {
            $xml .= self::url(
                $siteUrl . '/categories/' . $category->id,
                '0.6',
                'weekly',
                $category->updated_at
            );
        }

        $xml .= '</urlset>';

        return $xml;
    }

    public static function generateRobotsTxt(): string
    {
        $siteUrl = self::siteUrl();
        $customRules = trim((string)SystemConfig::getConfig('seo_robots_custom', ''));

        $txt = "User-agent: *\n";
        $txt .= "Allow: /\n";
        $txt .= "Allow: /api/articles\n";
        $txt .= "Allow: /api/tutorials\n";
        $txt .= "Allow: /api/categories\n";
        $txt .= "Allow: /api/home\n";
        $txt .= "Allow: /api/config\n";
        $txt .= "Allow: /api/seo\n";
        $txt .= "Disallow: /admin/\n";
        $txt .= "Disallow: /kaiii/\n";
        $txt .= "Disallow: /api/auth/\n";
        $txt .= "Disallow: /api/user/\n";
        $txt .= "Disallow: /runtime/\n";
        $txt .= "Disallow: /vendor/\n";
        $txt .= "Disallow: /think/\n";
        if ($customRules !== '') {
            $txt .= "\n" . $customRules . "\n";
        }
        $txt .= "\nSitemap: {$siteUrl}/sitemap.xml\n";

        return $txt;
    }

    public static function writeStaticFiles(?string $basePath = null): array
    {
        $basePath = $basePath ?: rtrim(str_replace('\\', '/', root_path() . 'public'), '/');
        if (!is_dir($basePath) && !mkdir($basePath, 0775, true) && !is_dir($basePath)) {
            throw new \RuntimeException('Unable to create public directory: ' . $basePath);
        }

        $sitemapPath = $basePath . '/sitemap.xml';
        $robotsPath = $basePath . '/robots.txt';

        file_put_contents($sitemapPath, self::generateSitemapXml());
        file_put_contents($robotsPath, self::generateRobotsTxt());

        return [
            'sitemap' => $sitemapPath,
            'robots' => $robotsPath,
        ];
    }

    public static function readStaticFile(string $filename): ?string
    {
        $path = rtrim(str_replace('\\', '/', root_path() . 'public'), '/') . '/' . ltrim($filename, '/');
        if (!is_file($path)) {
            return null;
        }

        $content = file_get_contents($path);
        return $content === false ? null : $content;
    }

    private static function siteUrl(): string
    {
        return rtrim((string)SystemConfig::getConfig('seo_site_url', ''), '/');
    }

    private static function url(string $loc, string $priority = '0.5', string $changefreq = 'monthly', string $lastmod = null): string
    {
        $xml = "  <url>\n";
        $xml .= "    <loc>{$loc}</loc>\n";
        if ($lastmod) {
            $xml .= "    <lastmod>" . date('Y-m-d', strtotime($lastmod)) . "</lastmod>\n";
        }
        $xml .= "    <changefreq>{$changefreq}</changefreq>\n";
        $xml .= "    <priority>{$priority}</priority>\n";
        $xml .= "  </url>\n";

        return $xml;
    }
}
