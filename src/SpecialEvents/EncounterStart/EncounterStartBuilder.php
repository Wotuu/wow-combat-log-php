<?php

namespace Wotuu\WowCombatLog\SpecialEvents\EncounterStart;

use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\EncounterStart\Versions\V20\EncounterStartV20;
use Wotuu\WowCombatLog\SpecialEvents\EncounterStart\Versions\V9\EncounterStartV9;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEventBuilderInterface;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;
use Carbon\Carbon;

class EncounterStartBuilder implements SpecialEventBuilderInterface
{
    use ResolvesCombatLogFormat;

    /**
     * @param  array<int, mixed>                    $parameters
     * @return SpecialEvent&EncounterStartInterface
     */
    public static function create(
        int    $combatLogVersion,
        Carbon $timestamp,
        string $eventName,
        array  $parameters,
        string $rawEvent,
    ): SpecialEvent {
        /** @var class-string<SpecialEvent&EncounterStartInterface> $className */
        $className = self::resolveClassName($combatLogVersion);

        return new $className($combatLogVersion, $timestamp, $eventName, $parameters, $rawEvent);
    }

    public static function getClassNamesByFirstCombatLogVersion(): array
    {
        return [
            CombatLogLineage::Classic->value => [
                CombatLogVersion::CLASSIC => EncounterStartV9::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => EncounterStartV20::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => EncounterStartV20::class,
            ],
        ];
    }
}
