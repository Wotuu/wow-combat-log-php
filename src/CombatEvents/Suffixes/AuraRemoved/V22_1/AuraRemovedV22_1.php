<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraRemoved\V22_1;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraBase;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraRemoved\AuraRemovedInterface;
use Override;

class AuraRemovedV22_1 extends AuraBase implements AuraRemovedInterface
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
