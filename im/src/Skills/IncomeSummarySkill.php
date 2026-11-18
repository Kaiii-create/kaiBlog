<?php

class IncomeSummarySkill extends AbstractSkill
{
    public function code()
    {
        return 'income_summary';
    }

    public function name()
    {
        return '收入总结';
    }

    public function description()
    {
        return '返回指定月份收入、支出和结余概况。';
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
                'income_total' => isset($overview['income_total']) ? $overview['income_total'] : 0,
                'expense_total' => isset($overview['expense_total']) ? $overview['expense_total'] : 0,
                'balance_total' => isset($overview['balance_total']) ? $overview['balance_total'] : 0,
            ),
            array(
                'overview' => $overview,
                'top_income_tags' => isset($overview['top_income_tags']) ? $overview['top_income_tags'] : array(),
            ),
            $this->tools($context, array('get_month_overview'))
        );
    }
}
