<?php

class MemberQueryService
{
    protected $reportQueryService;

    public function __construct(ReportQueryService $reportQueryService = null)
    {
        $this->reportQueryService = $reportQueryService ? $reportQueryService : new ReportQueryService();
    }

    public function getExpenseCompare($familyId, TimeRange $timeRange = null, $limit = 5)
    {
        $overview = $this->reportQueryService->getMonthOverview($familyId, $timeRange);
        $items = isset($overview['member_expense_rank']) ? $overview['member_expense_rank'] : array();
        return array_slice($items, 0, max(1, intval($limit)));
    }
}
