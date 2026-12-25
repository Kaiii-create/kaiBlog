<?php
namespace app\common\service;

use app\common\model\SystemConfig;

class ArticleCoverService
{
    private const BACKGROUND_DIR = 'public/images';

    /**
     * 为自动生成的文章挑选随机封面背景图。
     * 不再合成带文字的新图片，也不向正文注入合成图。
     */
    public static function prepareArticleAssets(string $title, string $content): array
    {
        $coverUrl = self::pickBackgroundUrl();

        return [
            'cover' => $coverUrl,
            'content' => $content,
        ];
    }

    public static function getConfiguredBackgrounds(): array
    {
        $raw = '';
        try {
            $raw = (string)SystemConfig::getConfig('article_cover_backgrounds', '');
        } catch (\Throwable $e) {
            $raw = '';
        }

        return self::parseBackgroundList($raw);
    }

    public static function pickBackgroundUrl(): string
    {
        $configured = self::getConfiguredBackgrounds();
        if (!empty($configured)) {
            return $configured[array_rand($configured)];
        }

        return self::pickLocalFallbackBackground();
    }

    private static function parseBackgroundList(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }

        if ($raw[0] === '[') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return self::normalizeUrlList($decoded);
            }
        }

        $lines = preg_split('/[\r\n,]+/', $raw) ?: [];
        return self::normalizeUrlList($lines);
    }

    private static function normalizeUrlList(array $items): array
    {
        $urls = [];
        foreach ($items as $item) {
            if (!is_string($item)) {
                continue;
            }
            $url = trim($item);
            if ($url === '') {
                continue;
            }
            $urls[] = $url;
        }

        return array_values(array_unique($urls));
    }

    private static function pickLocalFallbackBackground(): string
    {
        $basePath = self::rootPath() . self::BACKGROUND_DIR;
        if (!is_dir($basePath)) {
            return '';
        }

        $files = [];
        foreach (['*.jpg', '*.jpeg', '*.png', '*.webp'] as $pattern) {
            $matched = glob($basePath . DIRECTORY_SEPARATOR . $pattern) ?: [];
            $files = array_merge($files, $matched);
        }

        if (empty($files)) {
            return '';
        }

        $picked = $files[array_rand($files)];
        return '/images/' . basename($picked);
    }

    private static function rootPath(): string
    {
        if (function_exists('app')) {
            return app()->getRootPath();
        }

        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR;
    }
}
