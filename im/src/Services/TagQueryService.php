<?php

class TagQueryService
{
    protected $reportQueryService;

    public function __construct(ReportQueryService $reportQueryService = null)
    {
        $this->reportQueryService = $reportQueryService ? $reportQueryService : new ReportQueryService();
    }

    public function getExpenseTagRanking($familyId, TimeRange $timeRange = null, $limit = 5)
    {
        $overview = $this->reportQueryService->getMonthOverview($familyId, $timeRange);
        $items = isset($overview['top_expense_tags']) ? $overview['top_expense_tags'] : array();
        return array_slice($items, 0, max(1, intval($limit)));
    }
}
