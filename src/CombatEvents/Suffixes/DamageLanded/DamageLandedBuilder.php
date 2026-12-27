<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLanded;

use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLanded\V20\DamageLandedV20;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLanded\V22\DamageLandedV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\SuffixBuilderInterface;
use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;

class DamageLandedBuilder implements SuffixBuilderInterface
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
                CombatLogVersion::CLASSIC => DamageLandedV20::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => DamageLandedV20::class,
                CombatLogVersion::RETAIL_11_0_5 => DamageLandedV22::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => DamageLandedV22::class,
            ],
        ];
    }
}
