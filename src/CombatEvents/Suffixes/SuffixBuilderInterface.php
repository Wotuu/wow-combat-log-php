<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes;

interface SuffixBuilderInterface
{
    public static function create(int $combatLogVersion): Suffix;
}
