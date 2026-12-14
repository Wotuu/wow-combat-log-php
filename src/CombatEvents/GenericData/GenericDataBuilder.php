<?php

namespace Wotuu\WowCombatLog\CombatEvents\GenericData;

use Wotuu\WowCombatLog\CombatEvents\GenericData\Versions\All\GenericDataAll;

class GenericDataBuilder
{
    public static function create(int $combatLogVersion): GenericDataInterface
    {
        return new GenericDataAll();
    }
}
