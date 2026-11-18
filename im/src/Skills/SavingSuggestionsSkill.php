<?php

class SavingSuggestionsSkill extends AbstractSkill
{
    public function code()
    {
        return 'saving_suggestions';
    }

    public function name()
    {
        return '省钱建议';
    }

    public function description()
    {
        return '组合总览、标签排行和大额支出，提供给 AI 生成建议。';
    }

    public function execute(ParsedQuery $query, SkillContext $context)
    {
        $reportService = $context->getService('report_query');
        $tagService = $context->getService('tag_query');
        $familyId = intval($query->getFilter('family_id', 0));

        $overview = $reportService ? $reportService->getMonthOverview($familyId, $query->timeRange) : array();
        $tags = $tagService ? $tagService->getExpenseTagRanking($familyId, $query->timeRange, 5) : array();
        $largeExpenses = $reportService ? $reportService->getLargeExpenses($familyId, $query->timeRange, 5) : array();

        return new SkillResult(
            $this->code(),
            $this->name(),
            array(
                'month' => $query->timeRange->month,
                'focus_tags' => $tags,
            ),
            array(
                'overview' => $overview,
                'expense_tags' => $tags,
                'large_expenses' => $largeExpenses,
            ),
            $this->tools($context, array('get_month_overview', 'get_expense_tag_ranking', 'get_large_expense_list'))
        );
    }
}
