<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Override;

abstract class SpellTargetBase extends SpellBase
{
    private string $auraType;

    public function getAuraType(): string
    {
        return $this->auraType;
    }

    /**
     * @return HasParameters|$this
     */
    #[Override]
    public function setParameters(array $parameters): HasParameters
    {
        parent::setParameters($parameters);

        $this->auraType = $parameters[3];

        return $this;
    }

    #[Override]
    public function getParameterCount(): int
    {
        return 4;
    }
}
