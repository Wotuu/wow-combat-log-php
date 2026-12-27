<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageSupport;

use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageSupport\V20\DamageSupportV20;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageSupport\V22\DamageSupportV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\SuffixBuilderInterface;
use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;

class DamageSupportBuilder implements SuffixBuilderInterface
{
    use ResolvesCombatLogFormat;

    public static function create(int $combatLogVersion): Suffix
    {
        /** @var class-string<Suffix> $className */
        $className = self::resolveClassName($combatLogVersion);

        return new $className($combatLogVersion);
    }

    public static function getClassNamesByFirstCombatLogVersion(): array
    {
        return [
            CombatLogLineage::Classic->value => [
                CombatLogVersion::CLASSIC => DamageSupportV20::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => DamageSupportV20::class,
                CombatLogVersion::RETAIL_11_0_5 => DamageSupportV22::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => DamageSupportV22::class,
            ],
        ];
    }
}
