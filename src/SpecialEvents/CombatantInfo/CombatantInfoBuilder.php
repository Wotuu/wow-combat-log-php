<?php

namespace Wotuu\WowCombatLog\SpecialEvents\CombatantInfo;

use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\CombatantInfo\Versions\V21\CombatantInfoV21;
use Wotuu\WowCombatLog\SpecialEvents\CombatantInfo\Versions\V22\CombatantInfoV22;
use Wotuu\WowCombatLog\SpecialEvents\CombatantInfo\Versions\V22Forever\CombatantInfoV22Forever;
use Wotuu\WowCombatLog\SpecialEvents\CombatantInfo\Versions\V9SoD\CombatantInfoV9SoD;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEventBuilderInterface;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;
use Carbon\Carbon;

class CombatantInfoBuilder implements SpecialEventBuilderInterface
{
    use ResolvesCombatLogFormat;

    /**
     * @param  array<int, mixed>                   $parameters
     * @return SpecialEvent&CombatantInfoInterface
     */
    public static function create(
        int    $combatLogVersion,
        Carbon $timestamp,
        string $eventName,
        array  $parameters,
        string $rawEvent,
    ): SpecialEvent {
        /** @var class-string<SpecialEvent&CombatantInfoInterface> $className */
        $className = self::resolveClassName($combatLogVersion);

        return new $className($combatLogVersion, $timestamp, $eventName, $parameters, $rawEvent);
    }

    public static function getClassNamesByFirstCombatLogVersion(): array
    {
        return [
            CombatLogLineage::Classic->value => [
                CombatLogVersion::CLASSIC            => CombatantInfoV22::class,
                CombatLogVersion::CLASSIC_SOD_1_15_5 => CombatantInfoV9SoD::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => CombatantInfoV21::class,
                CombatLogVersion::RETAIL_12_0_1 => CombatantInfoV22::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => CombatantInfoV22Forever::class,
            ],
        ];
    }
}
