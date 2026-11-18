<?php

class ImServiceFactory
{
    public static function makeSkillContext()
    {
        $reportQueryService = new ReportQueryService();

        return new SkillContext(
            array(
                'report_query' => $reportQueryService,
                'tag_query' => new TagQueryService($reportQueryService),
                'member_query' => new MemberQueryService($reportQueryService),
                'trend_query' => new TrendQueryService($reportQueryService),
                'budget_query' => new BudgetQueryService(),
                'conversation_context' => new ConversationContextService(),
            ),
            new ToolRegistry()
        );
    }
}
