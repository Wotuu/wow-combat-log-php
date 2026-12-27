<?php

namespace Wotuu\WowCombatLog\SpecialEvents\SpellAbsorbed;

use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEventBuilderInterface;
use Wotuu\WowCombatLog\SpecialEvents\SpellAbsorbed\Versions\V20\SpellAbsorbedV20;
use Wotuu\WowCombatLog\SpecialEvents\SpellAbsorbed\Versions\V9\SpellAbsorbedV9;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;
use Carbon\Carbon;

class SpellAbsorbedBuilder implements SpecialEventBuilderInterface
{
    use ResolvesCombatLogFormat;

    /**
     * @param  array<int, mixed>                   $parameters
     * @return SpecialEvent&SpellAbsorbedInterface
     */
    public static function create(
        int    $combatLogVersion,
        Carbon $timestamp,
        string $eventName,
        array  $parameters,
        string $rawEvent,
    ): SpecialEvent {
        /** @var class-string<SpecialEvent&SpellAbsorbedInterface> $className */
        $className = self::resolveClassName($combatLogVersion);

        return new $className($combatLogVersion, $timestamp, $eventName, $parameters, $rawEvent);
    }

    public static function getClassNamesByFirstCombatLogVersion(): array
    {
        return [
            CombatLogLineage::Classic->value => [
                CombatLogVersion::CLASSIC => SpellAbsorbedV9::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => SpellAbsorbedV20::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => SpellAbsorbedV20::class,
            ],
        ];
    }
}
