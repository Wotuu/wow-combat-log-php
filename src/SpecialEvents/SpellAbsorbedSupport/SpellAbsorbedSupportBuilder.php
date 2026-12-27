<?php

namespace Wotuu\WowCombatLog\SpecialEvents\SpellAbsorbedSupport;

use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEventBuilderInterface;
use Wotuu\WowCombatLog\SpecialEvents\SpellAbsorbedSupport\Versions\V20\SpellAbsorbedSupportV20;
use Wotuu\WowCombatLog\SpecialEvents\SpellAbsorbedSupport\Versions\V9\SpellAbsorbedSupportV9;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;
use Carbon\Carbon;

class SpellAbsorbedSupportBuilder implements SpecialEventBuilderInterface
{
    use ResolvesCombatLogFormat;

    /**
     * @param  array<int, mixed>                          $parameters
     * @return SpecialEvent&SpellAbsorbedSupportInterface
     */
    public static function create(
        int    $combatLogVersion,
        Carbon $timestamp,
        string $eventName,
        array  $parameters,
        string $rawEvent,
    ): SpecialEvent {
        /** @var class-string<SpecialEvent&SpellAbsorbedSupportInterface> $className */
        $className = self::resolveClassName($combatLogVersion);

        return new $className($combatLogVersion, $timestamp, $eventName, $parameters, $rawEvent);
    }

    public static function getClassNamesByFirstCombatLogVersion(): array
    {
        return [
            CombatLogLineage::Classic->value => [
                CombatLogVersion::CLASSIC => SpellAbsorbedSupportV9::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => SpellAbsorbedSupportV20::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => SpellAbsorbedSupportV20::class,
            ],
        ];
    }
}
