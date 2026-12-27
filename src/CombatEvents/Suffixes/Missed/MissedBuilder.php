<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\Missed;

use Wotuu\WowCombatLog\CombatEvents\Suffixes\Missed\V20\MissedV20;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Missed\V22\MissedV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Missed\V9SoD\MissedV9SoD;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\SuffixBuilderInterface;
use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;

class MissedBuilder implements SuffixBuilderInterface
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
                CombatLogVersion::CLASSIC            => MissedV20::class,
                CombatLogVersion::CLASSIC_SOD_1_15_5 => MissedV9SoD::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => MissedV20::class,
                CombatLogVersion::RETAIL_11_0_5 => MissedV22::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => MissedV22::class,
            ],
        ];
    }
}
