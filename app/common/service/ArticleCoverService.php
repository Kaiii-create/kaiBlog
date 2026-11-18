<?php
namespace app\common\service;

class ArticleCoverService
{
    private const BACKGROUND_DIR = 'public/images';
    private const OUTPUT_DIR = 'public/uploads/ai-covers';

    public static function prepareArticleAssets(string $title, string $content): array
    {
        $backgroundUrl = self::pickBackgroundUrl();
        if ($backgroundUrl === '') {
            return [
                'cover' => '',
                'content' => $content,
            ];
        }

        $coverUrl = self::renderCover($title, $backgroundUrl);
        $contentWithCover = self::injectCoverImage($content, $coverUrl ?: $backgroundUrl, $title);

        return [
            'cover' => $coverUrl ?: $backgroundUrl,
            'content' => $contentWithCover,
        ];
    }

    private static function pickBackgroundUrl(): string
    {
        $basePath = self::rootPath() . self::BACKGROUND_DIR;
        if (!is_dir($basePath)) {
            return '';
        }

        $files = glob($basePath . DIRECTORY_SEPARATOR . '*.jpg') ?: [];
        if (empty($files)) {
            return '';
        }

        $picked = $files[array_rand($files)];
        return '/images/' . basename($picked);
    }

    private static function renderCover(string $title, string $backgroundUrl): string
    {
        $backgroundPath = self::rootPath() . 'public' . str_replace('/', DIRECTORY_SEPARATOR, $backgroundUrl);
        if (!is_file($backgroundPath)) {
            return '';
        }

        if (!function_exists('imagecreatefromjpeg') || !function_exists('imagettftext')) {
            return '';
        }

        $fontPath = self::resolveFontPath();
        if ($fontPath === '') {
            return '';
        }

        $image = @imagecreatefromjpeg($backgroundPath);
        if (!$image) {
            return '';
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        $width = imagesx($image);
        $height = imagesy($image);

        self::drawOverlay($image, $width, $height);
        self::drawTitle($image, $title, $fontPath, $width, $height);

        $relativeDir = '/uploads/ai-covers/' . date('Ymd');
        $outputDir = self::rootPath() . 'public' . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $filename = date('His') . '_' . substr(md5($title . microtime(true)), 0, 10) . '.jpg';
        $outputPath = $outputDir . DIRECTORY_SEPARATOR . $filename;
        imagejpeg($image, $outputPath, 90);
        imagedestroy($image);

        return $relativeDir . '/' . $filename;
    }

    private static function drawOverlay($image, int $width, int $height): void
    {
        $topColor = imagecolorallocatealpha($image, 8, 18, 38, 64);
        $bottomColor = imagecolorallocatealpha($image, 4, 10, 24, 26);

        imagefilledrectangle($image, 0, 0, $width, $height, $topColor);
        imagefilledrectangle($image, 0, (int)($height * 0.52), $width, $height, $bottomColor);

        $panelColor = imagecolorallocatealpha($image, 255, 255, 255, 88);
        imagefilledrectangle(
            $image,
            (int)($width * 0.05),
            (int)($height * 0.12),
            (int)($width * 0.95),
            (int)($height * 0.88),
            $panelColor
        );
    }

    private static function drawTitle($image, string $title, string $fontPath, int $width, int $height): void
    {
        $title = trim(preg_replace('/\s+/u', ' ', $title));
        if ($title === '') {
            $title = '技术文章';
        }

        $maxWidth = (int)($width * 0.78);
        $fontSize = max(18, min(32, (int)($width / 24)));
        $lines = [];

        while ($fontSize >= 16) {
            $lines = self::wrapTitle($title, $fontPath, $fontSize, $maxWidth);
            if (count($lines) <= 3) {
                break;
            }
            $fontSize -= 2;
        }

        if (count($lines) > 3) {
            $lines = array_slice($lines, 0, 3);
            $last = $lines[2];
            if (mb_strlen($last) > 18) {
                $lines[2] = mb_substr($last, 0, 18) . '...';
            }
        }

        $lineHeight = $fontSize + 12;
        $textHeight = count($lines) * $lineHeight;
        $startY = (int)(($height - $textHeight) / 2) + $fontSize + 8;

        $shadowColor = imagecolorallocatealpha($image, 0, 0, 0, 72);
        $textColor = imagecolorallocate($image, 255, 255, 255);

        foreach ($lines as $index => $line) {
            $bbox = imagettfbbox($fontSize, 0, $fontPath, $line);
            $lineWidth = (int)abs($bbox[2] - $bbox[0]);
            $x = (int)(($width - $lineWidth) / 2);
            $y = $startY + $index * $lineHeight;

            imagettftext($image, $fontSize, 0, $x + 2, $y + 2, $shadowColor, $fontPath, $line);
            imagettftext($image, $fontSize, 0, $x, $y, $textColor, $fontPath, $line);
        }
    }

    private static function wrapTitle(string $title, string $fontPath, int $fontSize, int $maxWidth): array
    {
        $chars = preg_split('//u', $title, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $buffer = '';

        foreach ($chars as $char) {
            $test = $buffer . $char;
            $bbox = imagettfbbox($fontSize, 0, $fontPath, $test);
            $lineWidth = (int)abs($bbox[2] - $bbox[0]);
            if ($buffer !== '' && $lineWidth > $maxWidth) {
                $lines[] = $buffer;
                $buffer = $char;
                continue;
            }
            $buffer = $test;
        }

        if ($buffer !== '') {
            $lines[] = $buffer;
        }

        return $lines;
    }

    private static function injectCoverImage(string $content, string $coverUrl, string $title): string
    {
        if ($coverUrl === '') {
            return $content;
        }

        $coverHtml = sprintf(
            '<figure class="article-auto-cover" style="margin:0 0 24px;"><img src="%s" alt="%s" loading="lazy" style="display:block;width:100%%;border-radius:18px;box-shadow:0 18px 42px rgba(15,23,42,.16);" /></figure>',
            htmlspecialchars($coverUrl, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
        );

        if (trim($content) === '') {
            return $coverHtml;
        }

        if (stripos($content, $coverUrl) !== false) {
            return $content;
        }

        if (preg_match('/<\/p>/i', $content, $matches, PREG_OFFSET_CAPTURE)) {
            $offset = $matches[0][1] + strlen($matches[0][0]);
            return substr($content, 0, $offset) . $coverHtml . substr($content, $offset);
        }

        return $coverHtml . $content;
    }

    private static function resolveFontPath(): string
    {
        $candidates = [
            self::rootPath() . 'app/common/assets/fonts/NotoSansCJKsc-Regular.otf',
            self::rootPath() . 'app/common/assets/fonts/msyh.ttc',
            'C:\\Windows\\Fonts\\simhei.ttf',
            'C:\\Windows\\Fonts\\msyh.ttc',
            '/usr/share/fonts/truetype/wqy/wqy-microhei.ttc',
            '/usr/share/fonts/truetype/arphic/ukai.ttc',
            '/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return '';
    }

    private static function rootPath(): string
    {
        if (function_exists('app')) {
            return app()->getRootPath();
        }

        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR;
    }
}
