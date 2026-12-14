<?php

namespace Wotuu\WowCombatLog\CombatEvents\Prefixes;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Override;

class Swing extends Prefix
{
    public function getParameterCount(): int
    {
        return 0;
    }

    #[Override]
    public function setParameters(array $parameters): HasParameters
    {
        return $this;
    }
}
