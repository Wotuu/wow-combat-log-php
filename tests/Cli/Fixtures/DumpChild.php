<?php

namespace Wotuu\WowCombatLog\Tests\Cli\Fixtures;

use LogicException;
use Override;

class DumpChild extends DumpParent
{
    public function hasThird(): int
    {
        return 3;
    }

    #[Override]
    public function getFirst(): string
    {
        return 'child';
    }

    public function getWithArgument(int $argument): int
    {
        return $argument;
    }

    public function getWithOptionalArgument(int $argument = 4): int
    {
        return $argument;
    }

    public function getThrowing(): int
    {
        throw new LogicException('Not available');
    }

    public function compute(): int
    {
        return 5;
    }

    public static function getStatic(): int
    {
        return 6;
    }

    protected function getProtected(): int
    {
        return 7;
    }
}
