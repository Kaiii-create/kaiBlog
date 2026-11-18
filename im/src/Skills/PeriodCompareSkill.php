<?php

class PeriodCompareSkill extends AbstractSkill
{
    public function code()
    {
        return 'period_compare';
    }

    public function name()
    {
        return '区间对比';
    }

    public function description()
    {
        return '返回两个时间区间的收支总览对比。';
    }

    public function execute(ParsedQuery $query, SkillContext $context)
    {
        $service = $context->getService('report_query');
        $familyId = intval($query->getFilter('family_id', 0));
        $compareRange = $query->compareRange;
        $comparison = $service ? $service->compareMonthOverview($familyId, $query->timeRange, $compareRange ? $compareRange->compareRange : null) : array();

        return new SkillResult(
            $this->code(),
            $this->name(),
            array(
                'primary_month' => $query->timeRange ? $query->timeRange->month : '',
                'compare_month' => $compareRange && $compareRange->compareRange ? $compareRange->compareRange->month : '',
            ),
            array(
                'comparison' => $comparison,
            ),
            $this->tools($context, array('compare_period_overview'))
        );
    }
}
