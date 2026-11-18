<?php

class MemberCompareSkill extends AbstractSkill
{
    public function code()
    {
        return 'member_compare';
    }

    public function name()
    {
        return '成员支出对比';
    }

    public function description()
    {
        return '返回指定月份家庭成员支出排行。';
    }

    public function execute(ParsedQuery $query, SkillContext $context)
    {
        $service = $context->getService('member_query');
        $familyId = intval($query->getFilter('family_id', 0));
        $limit = intval($query->getFilter('limit', 5));
        $items = $service ? $service->getExpenseCompare($familyId, $query->timeRange, $limit) : array();

        return new SkillResult(
            $this->code(),
            $this->name(),
            array(
                'month' => $query->timeRange->month,
                'top_member' => !empty($items[0]['name']) ? $items[0]['name'] : '',
                'top_amount' => !empty($items[0]['amount']) ? $items[0]['amount'] : 0,
            ),
            array(
                'items' => $items,
            ),
            $this->tools($context, array('get_member_expense_compare'))
        );
    }
}
