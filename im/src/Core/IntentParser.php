<?php

class IntentParser
{
    public function parse($text)
    {
        $text = trim((string)$text);

        if ($this->containsAny($text, array('对比', '比较', '相比'))) {
            return 'period_compare';
        }
        if ($this->containsAny($text, array('标签', '分类', '排行', '排名'))) {
            return 'expense_tag_ranking';
        }
        if ($this->containsAny($text, array('成员', '谁花', '谁用', '家庭成员'))) {
            return 'member_compare';
        }
        if ($this->containsAny($text, array('收入', '结余', '进账'))) {
            return 'income_summary';
        }
        if ($this->containsAny($text, array('大额', '高消费', '大笔'))) {
            return 'large_expense_analysis';
        }
        if ($this->containsAny($text, array('建议', '省钱', '优化'))) {
            return 'saving_suggestions';
        }

        return 'monthly_overview';
    }

    protected function containsAny($text, $keywords)
    {
        foreach ($keywords as $keyword) {
            if (mb_strpos($text, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }
}
