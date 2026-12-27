<?php

namespace Wotuu\WowCombatLog;

/**
 * A family of WoW clients whose combat log formats evolve along one line. Versions of different
 * lineages are never compared to each other, so a new Classic build never falls into a Retail format.
 */
enum CombatLogLineage: string
{
    case Classic = 'classic';
    case Retail  = 'retail';
    case Forever = 'forever';

    /**
     * Classic clients write combat log version 9, Retail clients 20 and up.
     */
    private const int FIRST_RETAIL_COMBAT_LOG_VERSION_NUMBER = 10;

    /**
     * WoW: Forever (project id 18) writes the combat log version number of Retail with a 1.x build. Classic Era
     * builds are 1.x too, but those write combat log version 9.
     */
    private const int FOREVER_MAJOR_VERSION = 1;

    public static function fromCombatLogVersion(int $combatLogVersion): self
    {
        if (intdiv($combatLogVersion, 1_000_000_000) < self::FIRST_RETAIL_COMBAT_LOG_VERSION_NUMBER) {
            return self::Classic;
        }

        return intdiv($combatLogVersion, 1_000_000) % 1_000 === self::FOREVER_MAJOR_VERSION
            ? self::Forever
            : self::Retail;
    }

    public function getOldestSupportedCombatLogVersion(): int
    {
        return match ($this) {
            self::Classic => CombatLogVersion::CLASSIC,
            self::Retail  => CombatLogVersion::RETAIL_10_1_0,
            self::Forever => CombatLogVersion::FOREVER_1_60_1,
        };
    }
}
