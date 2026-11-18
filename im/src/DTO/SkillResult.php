<?php

class SkillResult
{
    public $skillCode;
    public $title;
    public $summary;
    public $data;
    public $tools;
    public $renderMode;
    public $metadata;

    public function __construct($skillCode = '', $title = '', $summary = array(), $data = array(), $tools = array(), $renderMode = 'llm', $metadata = array())
    {
        $this->skillCode = $skillCode;
        $this->title = $title;
        $this->summary = is_array($summary) ? $summary : array();
        $this->data = is_array($data) ? $data : array();
        $this->tools = is_array($tools) ? $tools : array();
        $this->renderMode = $renderMode ? $renderMode : 'llm';
        $this->metadata = is_array($metadata) ? $metadata : array();
    }

    public function toArray()
    {
        $tools = array();
        foreach ($this->tools as $tool) {
            if ($tool instanceof ToolDefinition) {
                $tools[] = $tool->toArray();
                continue;
            }
            $tools[] = $tool;
        }

        return array(
            'skill_code' => $this->skillCode,
            'title' => $this->title,
            'summary' => $this->summary,
            'data' => $this->data,
            'tools' => $tools,
            'render_mode' => $this->renderMode,
            'metadata' => $this->metadata,
        );
    }
}
