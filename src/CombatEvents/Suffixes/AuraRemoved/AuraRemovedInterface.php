<?php

namespace Wotuu\WowCombatLog\CombatEvents\Suffixes\AuraRemoved;

interface AuraRemovedInterface
{
    public function getAuraType(): string;

    public function getAmount(): ?int;

    public function getUnknown(): ?int;
}
