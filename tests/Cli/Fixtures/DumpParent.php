<?php

namespace Wotuu\WowCombatLog\Tests\Cli\Fixtures;

class DumpParent
{
    public function getFirst(): string
    {
        return 'parent';
    }

    public function isSecond(): bool
    {
        return true;
    }
}
