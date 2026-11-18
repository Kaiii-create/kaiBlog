<?php

class LargeExpenseAnalysisSkill extends AbstractSkill
{
    public function code()
    {
        return 'large_expense_analysis';
    }

    public function name()
    {
        return '大额支出分析';
    }

    public function description()
    {
        return '返回指定月份大额支出列表。';
    }

    public function execute(ParsedQuery $query, SkillContext $context)
    {
        $service = $context->getService('report_query');
        $familyId = intval($query->getFilter('family_id', 0));
        $limit = intval($query->getFilter('limit', 10));
        $items = $service ? $service->getLargeExpenses($familyId, $query->timeRange, $limit) : array();

        return new SkillResult(
            $this->code(),
            $this->name(),
            array(
                'month' => $query->timeRange->month,
                'count' => count($items),
                'top_amount' => !empty($items[0]['amount']) ? $items[0]['amount'] : 0,
            ),
            array(
                'items' => $items,
            ),
            $this->tools($context, array('get_large_expense_list'))
        );
    }
}
