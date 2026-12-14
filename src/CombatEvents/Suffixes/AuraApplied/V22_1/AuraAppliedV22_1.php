<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraApplied\V22_1;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraApplied\AuraAppliedInterface;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraBase;
use Override;

class AuraAppliedV22_1 extends AuraBase implements AuraAppliedInterface
{
    private ?int $unknown = null;

    public function getUnknown(): ?int
    {
        return $this->unknown;
    }

    /**
     * @return HasParameters|$this
     */
    #[Override]
    public function setParameters(array $parameters): HasParameters
    {
        parent::setParameters($parameters);

        $this->unknown = $parameters[2] ?? null;

        return $this;
    }

    #[Override]
    public function getOptionalParameterCount(): int
    {
        return 2;
    }

    #[Override]
    public function getParameterCount(): int
    {
        return 3;
    }
}
