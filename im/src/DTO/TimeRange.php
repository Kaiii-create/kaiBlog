<?php

class TimeRange
{
    public $type;
    public $label;
    public $startDate;
    public $endDate;
    public $month;

    public function __construct($type = 'month', $label = '', $startDate = '', $endDate = '', $month = '')
    {
        $this->type = $type;
        $this->label = $label;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->month = $month;
    }

    public static function month($month, $label = '')
    {
        $month = trim((string)$month);
        if (!preg_match('/^(20\d{2})-(\d{2})$/', $month)) {
            $month = date('Y-m');
        }

        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        return new self('month', $label ? $label : $month, $startDate, $endDate, $month);
    }

    public function toArray()
    {
        return array(
            'type' => $this->type,
            'label' => $this->label,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'month' => $this->month,
        );
    }
}
