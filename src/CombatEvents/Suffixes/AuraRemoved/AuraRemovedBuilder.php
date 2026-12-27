<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraRemoved;

use Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraRemoved\V22\AuraRemovedV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraRemoved\V22_1\AuraRemovedV22_1;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\SuffixBuilderInterface;
use Wotuu\WowCombatLog\CombatLogLineage;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\Traits\ResolvesCombatLogFormat;

class AuraRemovedBuilder implements SuffixBuilderInterface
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
                CombatLogVersion::CLASSIC => AuraRemovedV22::class,
            ],
            CombatLogLineage::Retail->value => [
                CombatLogVersion::RETAIL_10_1_0 => AuraRemovedV22::class,
                CombatLogVersion::RETAIL_11_2_0 => AuraRemovedV22_1::class,
            ],
            CombatLogLineage::Forever->value => [
                CombatLogVersion::FOREVER_1_60_1 => AuraRemovedV22_1::class,
            ],
        ];
    }
}
