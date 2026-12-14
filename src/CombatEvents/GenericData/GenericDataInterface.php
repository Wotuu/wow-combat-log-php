<?php

namespace Wotuu\WowCombatLog\CombatEvents\GenericData;

use Wotuu\WowCombatLog\CombatEvents\Interfaces\HasParameters;
use Wotuu\WowCombatLog\Guid\Guid;

interface GenericDataInterface extends HasParameters
{
    public function getSourceGuidRaw(): string;

    public function getSourceGuid(): ?Guid;

    public function getSourceName(): string;

    public function getSourceFlags(): string;

    public function getSourceRaidFlags(): string;

    public function getDestGuidRaw(): string;

    public function getDestGuid(): ?Guid;

    public function getDestName(): string;

    public function getDestFlags(): string;

    public function getDestRaidFlags(): string;
}
