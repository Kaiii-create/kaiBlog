<?php

class ToolRegistry
{
    public function all()
    {
        return array(
            new ToolDefinition('get_month_overview', '月度总览查询', '按月份返回收入、支出、结余和记录数', array('family_id', 'month')),
            new ToolDefinition('get_expense_tag_ranking', '支出标签排行查询', '返回指定月份支出标签排行', array('family_id', 'month', 'limit')),
            new ToolDefinition('get_member_expense_compare', '成员支出对比查询', '返回指定月份家庭成员支出排行', array('family_id', 'month', 'limit')),
            new ToolDefinition('get_large_expense_list', '大额支出明细查询', '返回指定月份大额支出列表', array('family_id', 'month', 'limit')),
            new ToolDefinition('compare_period_overview', '区间总览对比查询', '返回两个时间区间的收支总览对比', array('family_id', 'primary_month', 'compare_month')),
        );
    }

    public function byCodes($codes)
    {
        $codes = is_array($codes) ? $codes : array($codes);
        $all = $this->all();
        $result = array();

        foreach ($all as $tool) {
            if (in_array($tool->code, $codes, true)) {
                $result[] = $tool;
            }
        }

        return $result;
    }
}
