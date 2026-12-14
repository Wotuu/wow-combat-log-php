<?php

namespace Wotuu\WowCombatLog\SpecialEvents\EncounterStart;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;

interface EncounterStartInterface extends HasParameters
{
    public function getEncounterId(): int;

    public function getEncounterName(): string;

    public function getDifficultyId(): int;

    public function getGroupSize(): int;

    public function getInstanceID(): int;
}
