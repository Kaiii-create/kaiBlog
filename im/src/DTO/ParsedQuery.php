<?php

class ParsedQuery
{
    public $rawText;
    public $intent;
    public $timeRange;
    public $compareRange;
    public $filters;
    public $meta;

    public function __construct($rawText = '', $intent = 'monthly_overview', TimeRange $timeRange = null, CompareRange $compareRange = null, $filters = array(), $meta = array())
    {
        $this->rawText = trim((string)$rawText);
        $this->intent = $intent ? $intent : 'monthly_overview';
        $this->timeRange = $timeRange ? $timeRange : TimeRange::month(date('Y-m'), '本月');
        $this->compareRange = $compareRange;
        $this->filters = is_array($filters) ? $filters : array();
        $this->meta = is_array($meta) ? $meta : array();
    }

    public function getFilter($key, $default = null)
    {
        return array_key_exists($key, $this->filters) ? $this->filters[$key] : $default;
    }

    public function toArray()
    {
        return array(
            'raw_text' => $this->rawText,
            'intent' => $this->intent,
            'time_range' => $this->timeRange ? $this->timeRange->toArray() : null,
            'compare_range' => $this->compareRange ? $this->compareRange->toArray() : null,
            'filters' => $this->filters,
            'meta' => $this->meta,
        );
    }
}
