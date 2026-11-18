<?php

class CompareRange
{
    public $primaryRange;
    public $compareRange;

    public function __construct(TimeRange $primaryRange = null, TimeRange $compareRange = null)
    {
        $this->primaryRange = $primaryRange;
        $this->compareRange = $compareRange;
    }

    public function toArray()
    {
        return array(
            'primary_range' => $this->primaryRange ? $this->primaryRange->toArray() : null,
            'compare_range' => $this->compareRange ? $this->compareRange->toArray() : null,
        );
    }
}
