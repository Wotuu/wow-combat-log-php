<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Override;

abstract class EmpowerLevelBase extends Suffix
{
    private int $powerLevel;

    public function getPowerLevel(): int
    {
        return $this->powerLevel;
    }

    #[Override]
    public function setParameters(array $parameters): HasParameters
    {
        parent::setParameters($parameters);

        $this->powerLevel = (int)$parameters[0];

        return $this;
    }

    public function getParameterCount(): int
    {
        return 1;
    }
}
