<?php

class TimeRangeParser
{
    public function parse($text)
    {
        $text = trim((string)$text);
        $now = new DateTime();

        if (mb_strpos($text, '上月') !== false || mb_strpos($text, '上个月') !== false) {
            return TimeRange::month($now->modify('first day of last month')->format('Y-m'), '上月');
        }

        if (mb_strpos($text, '本月') !== false || mb_strpos($text, '这个月') !== false || mb_strpos($text, '当月') !== false) {
            return TimeRange::month(date('Y-m'), '本月');
        }

        if (preg_match('/(20\d{2})[年\-\/](\d{1,2})月?/', $text, $matches)) {
            $month = $matches[1] . '-' . str_pad($matches[2], 2, '0', STR_PAD_LEFT);
            return TimeRange::month($month, $matches[1] . '年' . intval($matches[2]) . '月');
        }

        if (preg_match('/去年\s*(\d{1,2})月?/', $text, $matches)) {
            $year = intval(date('Y')) - 1;
            $month = $year . '-' . str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            return TimeRange::month($month, '去年' . intval($matches[1]) . '月');
        }

        if (preg_match('/(^|\D)(\d{1,2})月/', $text, $matches)) {
            $monthNumber = intval($matches[2]);
            if ($monthNumber >= 1 && $monthNumber <= 12) {
                $month = date('Y') . '-' . str_pad($monthNumber, 2, '0', STR_PAD_LEFT);
                return TimeRange::month($month, $monthNumber . '月');
            }
        }

        return TimeRange::month(date('Y-m'), '本月');
    }

    public function parseCompareRange($text)
    {
        $text = trim((string)$text);
        if (mb_strpos($text, '对比') === false && mb_strpos($text, '比较') === false && mb_strpos($text, '相比') === false) {
            return null;
        }

        $primaryRange = $this->parse($text);
        if (mb_strpos($text, '上月') !== false && (mb_strpos($text, '本月') !== false || mb_strpos($text, '这个月') !== false)) {
            return new CompareRange(TimeRange::month(date('Y-m'), '本月'), TimeRange::month(date('Y-m', strtotime('first day of last month')), '上月'));
        }

        return new CompareRange($primaryRange, null);
    }
}
