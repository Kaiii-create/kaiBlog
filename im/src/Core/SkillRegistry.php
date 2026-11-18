<?php

class SkillRegistry
{
    protected $skills;

    public function __construct($skills = null)
    {
        $this->skills = $skills;
    }

    public function all()
    {
        if ($this->skills === null) {
            $this->skills = array(
                new MonthlyOverviewSkill(),
                new ExpenseTagRankingSkill(),
                new MemberCompareSkill(),
                new IncomeSummarySkill(),
                new LargeExpenseAnalysisSkill(),
                new SavingSuggestionsSkill(),
                new PeriodCompareSkill(),
            );
        }

        return $this->skills;
    }

    public function findByCode($code)
    {
        foreach ($this->all() as $skill) {
            if ($skill->code() === $code) {
                return $skill;
            }
        }

        return null;
    }
}
