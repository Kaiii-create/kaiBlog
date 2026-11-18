<?php

class BudgetQueryService
{
    public function getBudgetVariance($familyId, TimeRange $timeRange = null)
    {
        return array(
            'family_id' => intval($familyId),
            'month' => $timeRange ? $timeRange->month : date('Y-m'),
            'status' => 'not_implemented',
        );
    }
}
