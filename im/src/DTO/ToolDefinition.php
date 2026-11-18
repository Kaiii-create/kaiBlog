<?php

class ToolDefinition
{
    public $code;
    public $name;
    public $description;
    public $params;

    public function __construct($code, $name, $description, $params = array())
    {
        $this->code = $code;
        $this->name = $name;
        $this->description = $description;
        $this->params = is_array($params) ? $params : array();
    }

    public function toArray()
    {
        return array(
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'params' => $this->params,
        );
    }
}
