<?php

class SkillRouter
{
    protected $registry;

    public function __construct(SkillRegistry $registry = null)
    {
        $this->registry = $registry ? $registry : new SkillRegistry();
    }

    public function route(ParsedQuery $query)
    {
        $skill = $this->registry->findByCode($query->intent);
        if ($skill) {
            return $skill;
        }

        foreach ($this->registry->all() as $candidate) {
            if ($candidate->supports($query)) {
                return $candidate;
            }
        }

        return $this->registry->findByCode('monthly_overview');
    }
}
