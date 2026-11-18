<?php

class MonthlyOverviewSkill extends AbstractSkill
{
    public function code()
    {
        return 'monthly_overview';
    }

    public function name()
    {
        return '月度总览';
    }

    public function description()
    {
        return '返回指定月份的收支总览和关键摘要。';
    }

    public function execute(ParsedQuery $query, SkillContext $context)
    {
        $service = $context->getService('report_query');
        $familyId = intval($query->getFilter('family_id', 0));
        $overview = $service ? $service->getMonthOverview($familyId, $query->timeRange) : array();

        return new SkillResult(
            $this->code(),
            $this->name(),
            array(
                'month' => $query->timeRange->month,
                'expense_total' => isset($overview['expense_total']) ? $overview['expense_total'] : 0,
                'income_total' => isset($overview['income_total']) ? $overview['income_total'] : 0,
                'balance_total' => isset($overview['balance_total']) ? $overview['balance_total'] : 0,
            ),
            array(
                'overview' => $overview,
            ),
            $this->tools($context, array('get_month_overview'))
        );
    }
}
