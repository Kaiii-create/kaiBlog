<?php

class ResponseBuilder
{
    public function buildSkillPayload(ParsedQuery $query, SkillResult $result)
    {
        return array(
            'query' => $query->toArray(),
            'skill_result' => $result->toArray(),
            'ai_context' => $this->buildAiContext($query, $result),
        );
    }

    public function buildAiContext(ParsedQuery $query, SkillResult $result)
    {
        return array(
            'skill_code' => $result->skillCode,
            'skill_title' => $result->title,
            'time_range' => $query->timeRange ? $query->timeRange->toArray() : null,
            'compare_range' => $query->compareRange ? $query->compareRange->toArray() : null,
            'summary' => $result->summary,
            'data' => $result->data,
            'tools' => $result->toArray()['tools'],
            'render_mode' => $result->renderMode,
        );
    }
}
