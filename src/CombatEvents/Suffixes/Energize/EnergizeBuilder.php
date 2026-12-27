<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\Energize;

use Wotuu\WowCombatLog\CombatEvents\Suffixes\Energize\V22\EnergizeV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Energize\V9\EnergizeV9;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\SuffixBuilderInterface;
use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;

class EnergizeBuilder implements SuffixBuilderInterface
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
                CombatLogVersion::CLASSIC            => EnergizeV22::class,
                CombatLogVersion::CLASSIC_SOD_1_15_5 => EnergizeV9::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => EnergizeV22::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => EnergizeV22::class,
            ],
        ];
    }
}
