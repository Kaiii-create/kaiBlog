<?php

class ExpenseTagRankingSkill extends AbstractSkill
{
    public function code()
    {
        return 'expense_tag_ranking';
    }

    public function name()
    {
        return '支出标签排行';
    }

    public function description()
    {
        return '返回指定月份支出标签排行。';
    }

    public function execute(ParsedQuery $query, SkillContext $context)
    {
        $service = $context->getService('tag_query');
        $familyId = intval($query->getFilter('family_id', 0));
        $limit = intval($query->getFilter('limit', 5));
        $items = $service ? $service->getExpenseTagRanking($familyId, $query->timeRange, $limit) : array();

        return new SkillResult(
            $this->code(),
            $this->name(),
            array(
                'month' => $query->timeRange->month,
                'top_tag' => !empty($items[0]['name']) ? $items[0]['name'] : '',
                'top_amount' => !empty($items[0]['amount']) ? $items[0]['amount'] : 0,
            ),
            array(
                'items' => $items,
            ),
            $this->tools($context, array('get_expense_tag_ranking'))
        );
    }
}
