<?php

class QueryParser
{
    protected $intentParser;
    protected $timeRangeParser;

    public function __construct(IntentParser $intentParser = null, TimeRangeParser $timeRangeParser = null)
    {
        $this->intentParser = $intentParser ? $intentParser : new IntentParser();
        $this->timeRangeParser = $timeRangeParser ? $timeRangeParser : new TimeRangeParser();
    }

    public function parse($text)
    {
        $text = trim((string)$text);
        $intent = $this->intentParser->parse($text);
        $timeRange = $this->timeRangeParser->parse($text);
        $compareRange = $this->timeRangeParser->parseCompareRange($text);

        return new ParsedQuery(
            $text,
            $intent,
            $timeRange,
            $compareRange,
            array(
                'limit' => $this->parseLimit($text),
                'tag_keyword' => $this->parseTagKeyword($text),
            ),
            array(
                'source' => 'query_parser',
            )
        );
    }

    protected function parseLimit($text)
    {
        if (preg_match('/前\s*(\d{1,2})/', $text, $matches)) {
            return intval($matches[1]);
        }

        return 5;
    }

    protected function parseTagKeyword($text)
    {
        $candidates = array('餐饮', '交通', '买菜', '购物', '娱乐', '住房', '医疗', '教育');
        foreach ($candidates as $candidate) {
            if (mb_strpos($text, $candidate) !== false) {
                return $candidate;
            }
        }

        return '';
    }
}
