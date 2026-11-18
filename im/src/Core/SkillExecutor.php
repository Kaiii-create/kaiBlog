<?php

class SkillExecutor
{
    protected $router;
    protected $context;

    public function __construct(SkillRouter $router = null, SkillContext $context = null)
    {
        $this->router = $router ? $router : new SkillRouter();
        $this->context = $context ? $context : ImServiceFactory::makeSkillContext();
    }

    public function execute(ParsedQuery $query)
    {
        $skill = $this->router->route($query);
        if (!$skill) {
            throw new Exception('skill not found');
        }

        return $skill->execute($query, $this->context);
    }
}
