<?php

abstract class AbstractSkill implements SkillInterface
{
    public function supports(ParsedQuery $query)
    {
        return $query->intent === $this->code();
    }

    protected function tools(SkillContext $context, $codes)
    {
        return $context->getToolRegistry()->byCodes($codes);
    }
}
