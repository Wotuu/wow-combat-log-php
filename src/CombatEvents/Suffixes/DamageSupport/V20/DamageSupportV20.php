<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageSupport\V20;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Damage\V20\DamageV20;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageSupport\DamageSupportInterface;
use Wotuu\WowCombatLog\Guid\Guid;
use Override;

class DamageSupportV20 extends DamageV20 implements DamageSupportInterface
{
    private ?Guid $supportGuid = null;

    public function getSupportGuid(): ?Guid
    {
        return $this->supportGuid;
    }

    #[Override]
    public function setParameters(array $parameters): HasParameters
    {
        parent::setParameters($parameters);

        $this->supportGuid = Guid::createFromGuidString($parameters[10]);

        return $this;
    }

    #[Override]
    public function getParameterCount(): int
    {
        return 11;
    }
}
