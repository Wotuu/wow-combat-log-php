<?php

namespace Wotuu\WowCombatLog\SpecialEvents\EncounterEnd;

use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\EncounterEnd\Versions\V20\EncounterEndV20;
use Wotuu\WowCombatLog\SpecialEvents\EncounterEnd\Versions\V9\EncounterEndV9;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEventBuilderInterface;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;
use Carbon\Carbon;

class EncounterEndBuilder implements SpecialEventBuilderInterface
{
    use ResolvesCombatLogFormat;

    /**
     * @param  array<int, mixed>                  $parameters
     * @return SpecialEvent&EncounterEndInterface
     */
    public static function create(
        int    $combatLogVersion,
        Carbon $timestamp,
        string $eventName,
        array  $parameters,
        string $rawEvent,
    ): SpecialEvent {
        /** @var class-string<SpecialEvent&EncounterEndInterface> $className */
        $className = self::resolveClassName($combatLogVersion);

        return new $className($combatLogVersion, $timestamp, $eventName, $parameters, $rawEvent);
    }

    public static function getClassNamesByFirstCombatLogVersion(): array
    {
        return [
            CombatLogLineage::Classic->value => [
                CombatLogVersion::CLASSIC => EncounterEndV9::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => EncounterEndV20::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => EncounterEndV20::class,
            ],
        ];
    }
}
