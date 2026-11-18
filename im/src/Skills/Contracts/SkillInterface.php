<?php

interface SkillInterface
{
    public function code();

    public function name();

    public function description();

    public function supports(ParsedQuery $query);

    public function execute(ParsedQuery $query, SkillContext $context);
}
