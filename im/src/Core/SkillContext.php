<?php

class SkillContext
{
    protected $services;
    protected $toolRegistry;

    public function __construct($services = array(), ToolRegistry $toolRegistry = null)
    {
        $this->services = is_array($services) ? $services : array();
        $this->toolRegistry = $toolRegistry ? $toolRegistry : new ToolRegistry();
    }

    public function getService($name)
    {
        return isset($this->services[$name]) ? $this->services[$name] : null;
    }

    public function getToolRegistry()
    {
        return $this->toolRegistry;
    }
}
