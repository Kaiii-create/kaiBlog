<?php

class TrendQueryService
{
    protected $reportQueryService;

    public function __construct(ReportQueryService $reportQueryService = null)
    {
        $this->reportQueryService = $reportQueryService ? $reportQueryService : new ReportQueryService();
    }

    public function getTopExpenseDays($familyId, TimeRange $timeRange = null, $limit = 5)
    {
        $overview = $this->reportQueryService->getMonthOverview($familyId, $timeRange);
        $items = isset($overview['top_expense_days']) ? $overview['top_expense_days'] : array();
        return array_slice($items, 0, max(1, intval($limit)));
    }
}
