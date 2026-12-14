<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Wotuu\WowCombatLog\Guid\Guid;
use Override;

class HealSupport extends Heal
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

        $this->supportGuid = Guid::createFromGuidString($parameters[5]);

        return $this;
    }

    #[Override]
    public function getParameterCount(): int
    {
        return 6;
    }
}
