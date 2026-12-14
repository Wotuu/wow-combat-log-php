<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Override;

class ExtraAttacks extends Suffix
{
    private int $amount;

    public function getAmount(): int
    {
        return $this->amount;
    }

    #[Override]
    public function setParameters(array $parameters): HasParameters
    {
        parent::setParameters($parameters);

        $this->amount = $parameters[0];

        return $this;
    }

    public function getParameterCount(): int
    {
        return 1;
    }
}
