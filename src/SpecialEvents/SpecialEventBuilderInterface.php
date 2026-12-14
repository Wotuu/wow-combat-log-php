<?php

namespace Wotuu\WowCombatLog\SpecialEvents;

use Carbon\Carbon;

interface SpecialEventBuilderInterface
{
    /**
     * @param array<int, mixed> $parameters
     */
    public static function create(
        int    $combatLogVersion,
        Carbon $timestamp,
        string $eventName,
        array  $parameters,
        string $rawEvent,
    ): SpecialEvent;
}
