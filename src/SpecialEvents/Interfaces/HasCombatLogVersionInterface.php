<?php

namespace Wotuu\WowCombatLog\SpecialEvents\Interfaces;

interface HasCombatLogVersionInterface
{
    public function getVersionLong(): int;

    public function isAdvancedLogEnabled(): bool;
}
