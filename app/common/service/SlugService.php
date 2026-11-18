<?php
namespace app\common\service;

use Overtrue\Pinyin\Pinyin;
use think\Model;

class SlugService
{
    public static function makeInitials(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        if (class_exists(Pinyin::class)) {
            try {
                $pinyin = new Pinyin();
                $parts = $pinyin->abbr($text);
                $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string)$parts));
                if ($slug !== '') {
                    return $slug;
                }
            } catch (\Throwable $e) {
            }
        }

        $result = [];
        $length = mb_strlen($text, 'UTF-8');
        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($text, $i, 1, 'UTF-8');
            if (preg_match('/[A-Za-z0-9]/', $char)) {
                $result[] = strtolower($char);
                continue;
            }

            $initial = self::getChineseInitial($char);
            if ($initial !== '') {
                $result[] = $initial;
            }
        }

        $slug = preg_replace('/[^a-z0-9]+/i', '', implode('', $result));
        return strtolower($slug ?: 'article');
    }

    public static function uniqueForModel(string $baseSlug, string $modelClass, ?int $ignoreId = null): string
    {
        $baseSlug = strtolower(trim($baseSlug));
        $baseSlug = preg_replace('/[^a-z0-9]+/i', '', $baseSlug);
        if ($baseSlug === '') {
            $baseSlug = 'article';
        }

        /** @var Model $modelClass */
        $slug = $baseSlug;
        $index = 2;

        while (self::slugExists($slug, $modelClass, $ignoreId)) {
            $slug = $baseSlug . $index;
            $index++;
        }

        return $slug;
    }

    private static function slugExists(string $slug, string $modelClass, ?int $ignoreId = null): bool
    {
        $query = $modelClass::where('slug', $slug);
        if ($ignoreId) {
            $query->where('id', '<>', $ignoreId);
        }
        return $query->count() > 0;
    }

    private static function getChineseInitial(string $char): string
    {
        $gbk = @iconv('UTF-8', 'GBK//IGNORE', $char);
        if ($gbk === false || $gbk === '') {
            return '';
        }

        $ascii = ord($gbk[0]);
        if ($ascii >= ord('A') && $ascii <= ord('Z')) {
            return strtolower($gbk[0]);
        }

        if (strlen($gbk) < 2) {
            return '';
        }

        $asc = ord($gbk[0]) * 256 + ord($gbk[1]) - 65536;

        if ($asc >= -20319 && $asc <= -20284) return 'a';
        if ($asc >= -20283 && $asc <= -19776) return 'b';
        if ($asc >= -19775 && $asc <= -19219) return 'c';
        if ($asc >= -19218 && $asc <= -18711) return 'd';
        if ($asc >= -18710 && $asc <= -18527) return 'e';
        if ($asc >= -18526 && $asc <= -18240) return 'f';
        if ($asc >= -18239 && $asc <= -17923) return 'g';
        if ($asc >= -17922 && $asc <= -17418) return 'h';
        if ($asc >= -17417 && $asc <= -16475) return 'j';
        if ($asc >= -16474 && $asc <= -16213) return 'k';
        if ($asc >= -16212 && $asc <= -15641) return 'l';
        if ($asc >= -15640 && $asc <= -15166) return 'm';
        if ($asc >= -15165 && $asc <= -14923) return 'n';
        if ($asc >= -14922 && $asc <= -14915) return 'o';
        if ($asc >= -14914 && $asc <= -14631) return 'p';
        if ($asc >= -14630 && $asc <= -14150) return 'q';
        if ($asc >= -14149 && $asc <= -14091) return 'r';
        if ($asc >= -14090 && $asc <= -13319) return 's';
        if ($asc >= -13318 && $asc <= -12839) return 't';
        if ($asc >= -12838 && $asc <= -12557) return 'w';
        if ($asc >= -12556 && $asc <= -11848) return 'x';
        if ($asc >= -11847 && $asc <= -11056) return 'y';
        if ($asc >= -11055 && $asc <= -10247) return 'z';

        return '';
    }
}
