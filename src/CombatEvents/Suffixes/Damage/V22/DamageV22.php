<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\Damage\V22;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Damage\V20\DamageV20;
use Override;

class DamageV22 extends DamageV20
{
    /**
     * @var string|null "AOE" or "ST"
     */
    private ?string $damageType = null;

    public function getDamageType(): ?string
    {
        return $this->damageType;
    }

    #[Override]
    public function setParameters(array $parameters): HasParameters
    {
        parent::setParameters($parameters);

        $this->damageType = $parameters[10] ?? null;

        return $this;
    }

    #[Override]
    public function getParameterCount(): int
    {
        return 11;
    }

    public function getOptionalParameterCount(): int
    {
        return 1;
    }
}
