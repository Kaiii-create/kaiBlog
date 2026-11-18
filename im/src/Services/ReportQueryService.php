<?php

class ReportQueryService
{
    protected $summaryService;

    public function __construct(FinanceSummaryService $summaryService = null)
    {
        $this->summaryService = $summaryService ? $summaryService : new FinanceSummaryService();
    }

    public function getMonthOverview($familyId, TimeRange $timeRange = null)
    {
        $familyId = intval($familyId);
        if ($familyId <= 0) {
            return array();
        }

        $month = $timeRange ? $timeRange->month : date('Y-m');
        return $this->summaryService->buildMonthSummary($familyId, $month);
    }

    public function getLargeExpenses($familyId, TimeRange $timeRange = null, $limit = 10)
    {
        $summary = $this->getMonthOverview($familyId, $timeRange);
        $items = isset($summary['recent_large_expenses']) ? $summary['recent_large_expenses'] : array();
        return array_slice($items, 0, max(1, intval($limit)));
    }

    public function compareMonthOverview($familyId, TimeRange $primaryRange = null, TimeRange $compareRange = null)
    {
        $primary = $this->getMonthOverview($familyId, $primaryRange);
        $compare = $this->getMonthOverview($familyId, $compareRange ? $compareRange : TimeRange::month(date('Y-m', strtotime('first day of last month')), '上月'));

        return array(
            'primary' => $primary,
            'compare' => $compare,
            'delta' => array(
                'expense_total' => round(floatval(isset($primary['expense_total']) ? $primary['expense_total'] : 0) - floatval(isset($compare['expense_total']) ? $compare['expense_total'] : 0), 2),
                'income_total' => round(floatval(isset($primary['income_total']) ? $primary['income_total'] : 0) - floatval(isset($compare['income_total']) ? $compare['income_total'] : 0), 2),
                'balance_total' => round(floatval(isset($primary['balance_total']) ? $primary['balance_total'] : 0) - floatval(isset($compare['balance_total']) ? $compare['balance_total'] : 0), 2),
            ),
        );
    }
}
