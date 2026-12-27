<?php

namespace Wotuu\WowCombatLog\SpecialEvents\DamageShield;

use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V20\DamageShieldV20;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V22\DamageShieldV22;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V9\DamageShieldV9;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V9SoD\DamageShieldV9SoD;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEventBuilderInterface;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;
use Carbon\Carbon;

class DamageShieldBuilder implements SpecialEventBuilderInterface
{
    use ResolvesCombatLogFormat;

    /**
     * @param  array<int, mixed>                  $parameters
     * @return SpecialEvent&DamageShieldInterface
     */
    public static function create(
        int    $combatLogVersion,
        Carbon $timestamp,
        string $eventName,
        array  $parameters,
        string $rawEvent,
    ): SpecialEvent {
        /** @var class-string<SpecialEvent&DamageShieldInterface> $className */
        $className = self::resolveClassName($combatLogVersion);

        return new $className($combatLogVersion, $timestamp, $eventName, $parameters, $rawEvent);
    }

    public static function getClassNamesByFirstCombatLogVersion(): array
    {
        return [
            CombatLogLineage::Classic->value => [
                CombatLogVersion::CLASSIC            => DamageShieldV9::class,
                CombatLogVersion::CLASSIC_SOD_1_15_5 => DamageShieldV9SoD::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => DamageShieldV20::class,
                CombatLogVersion::RETAIL_11_0_5 => DamageShieldV22::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => DamageShieldV22::class,
            ],
        ];
    }
}
