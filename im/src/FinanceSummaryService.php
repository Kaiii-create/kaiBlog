<?php

use think\Db;

class FinanceSummaryService
{
    public function buildCurrentMonthSummary($familyId)
    {
        return $this->buildMonthSummary($familyId, date('Y-m'));
    }

    public function buildMonthSummary($familyId, $month = '')
    {
        $month = $this->normalizeMonth($month);
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        $records = Db::name('bookkeeping_record')
            ->where('family_id', $familyId)
            ->where('book_date', 'between', array($startDate, $endDate))
            ->select();

        $expenseTotal = 0;
        $incomeTotal = 0;
        $tagExpenseMap = array();
        $tagIncomeMap = array();
        $memberExpenseMap = array();
        $memberIncomeMap = array();
        $dailyMap = array();

        $memberNames = Db::name('family_account_member')
            ->alias('fam')
            ->join('sp_member m', 'fam.user_id = m.id', 'LEFT')
            ->where(array('fam.family_id' => $familyId, 'fam.status' => 1))
            ->column('m.user_name', 'fam.user_id');

        foreach ($records as $record) {
            $amount = floatval($record['amount']);
            $tagName = $record['tag_name'] ? $record['tag_name'] : '未分类';
            $userName = isset($memberNames[$record['user_id']]) && $memberNames[$record['user_id']] ? $memberNames[$record['user_id']] : '家庭成员';
            if (!isset($dailyMap[$record['book_date']])) {
                $dailyMap[$record['book_date']] = array(
                    'expense_total' => 0,
                    'income_total' => 0,
                );
            }

            if ($record['type'] == 'income') {
                $incomeTotal += $amount;
                $dailyMap[$record['book_date']]['income_total'] += $amount;
                if (!isset($tagIncomeMap[$tagName])) {
                    $tagIncomeMap[$tagName] = 0;
                }
                $tagIncomeMap[$tagName] += $amount;
                if (!isset($memberIncomeMap[$userName])) {
                    $memberIncomeMap[$userName] = 0;
                }
                $memberIncomeMap[$userName] += $amount;
            } else {
                $expenseTotal += $amount;
                $dailyMap[$record['book_date']]['expense_total'] += $amount;
                if (!isset($tagExpenseMap[$tagName])) {
                    $tagExpenseMap[$tagName] = 0;
                }
                $tagExpenseMap[$tagName] += $amount;
                if (!isset($memberExpenseMap[$userName])) {
                    $memberExpenseMap[$userName] = 0;
                }
                $memberExpenseMap[$userName] += $amount;
            }
        }

        arsort($tagExpenseMap);
        arsort($tagIncomeMap);
        arsort($memberExpenseMap);
        arsort($memberIncomeMap);

        $topExpenseDays = array();
        foreach ($dailyMap as $bookDate => $dayData) {
            $topExpenseDays[] = array(
                'book_date' => $bookDate,
                'expense_total' => round($dayData['expense_total'], 2),
                'income_total' => round($dayData['income_total'], 2),
            );
        }
        usort($topExpenseDays, function ($a, $b) {
            if ($a['expense_total'] == $b['expense_total']) {
                return 0;
            }
            return ($a['expense_total'] < $b['expense_total']) ? 1 : -1;
        });

        $recentLargeExpenses = Db::name('bookkeeping_record')
            ->alias('r')
            ->join('sp_member m', 'r.user_id = m.id', 'LEFT')
            ->where(array('r.family_id' => $familyId, 'r.type' => 'expense'))
            ->where('r.book_date', 'between', array($startDate, $endDate))
            ->field('r.book_date,r.amount,r.tag_name,r.note,m.user_name')
            ->order('r.amount desc,r.id desc')
            ->limit(10)
            ->select();

        return array(
            'month' => $month,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'expense_total' => round($expenseTotal, 2),
            'income_total' => round($incomeTotal, 2),
            'balance_total' => round($incomeTotal - $expenseTotal, 2),
            'record_count' => count($records),
            'top_expense_tags' => $this->formatNameAmountList($tagExpenseMap, 5),
            'top_income_tags' => $this->formatNameAmountList($tagIncomeMap, 5),
            'member_expense_rank' => $this->formatNameAmountList($memberExpenseMap, 5),
            'member_income_rank' => $this->formatNameAmountList($memberIncomeMap, 5),
            'top_expense_days' => array_slice($topExpenseDays, 0, 5),
            'recent_large_expenses' => $recentLargeExpenses,
        );
    }

    protected function normalizeMonth($month)
    {
        $month = trim((string)$month);
        if ($month === '') {
            return date('Y-m');
        }
        if (preg_match('/^(20\d{2})-(\d{1,2})$/', $month, $matches)) {
            return $matches[1] . '-' . str_pad($matches[2], 2, '0', STR_PAD_LEFT);
        }

        return date('Y-m');
    }

    protected function formatNameAmountList($map, $limit)
    {
        $list = array();
        foreach ($map as $name => $amount) {
            $list[] = array(
                'name' => $name,
                'amount' => round($amount, 2),
            );
            if (count($list) >= $limit) {
                break;
            }
        }

        return $list;
    }
}
