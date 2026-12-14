<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\Missed;

use Wotuu\WowCombatLog\Guid\Guid;

interface MissedInterface
{
    public function getMissType(): Guid;

    public function isOffHand(): bool;

    public function getAmountMissed(): int;

    public function getAmountTotal(): int;

    public function isCritical(): bool;

    public function getDamageType(): ?string;
}
