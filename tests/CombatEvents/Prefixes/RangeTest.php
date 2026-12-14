<?php

namespace Wotuu\WowCombatLog\Tests\CombatEvents\Prefixes;

use Wotuu\WowCombatLog\CombatEvents\Prefixes\Range;
use Wotuu\WowCombatLog\CombatLogVersion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('CombatLog')]
#[Group('Range')]
final class RangeTest extends TestCase
{
    #[Test]
    #[DataProvider('getSpellSchoolMask_givenALoggedSchool_returnsTheMask_DataProvider')]
    public function getSpellSchoolMask_givenALoggedSchool_returnsTheMask(string $loggedSchool, int $expectedMask): void
    {
        // Arrange
        $range = new Range(CombatLogVersion::RETAIL_11_0_5);
        $range->setParameters([12345, 'Test Spell', $loggedSchool]);

        // Act
        $mask = $range->getSpellSchoolMask();

        // Assert
        $this->assertSame($expectedMask, $mask);
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function getSpellSchoolMask_givenALoggedSchool_returnsTheMask_DataProvider(): array
    {
        return [
            // How retail actually logs the prefix school - a plain (int) cast reads every one of these as 0
            'hex physical'         => ['0x1', 1],
            'hex holy'             => ['0x2', 2],
            'hex shadow'           => ['0x20', 32],
            'hex arcane'           => ['0x40', 64],
            'hex uppercase'        => ['0X20', 32],
            'hex multi school'     => ['0x7c', 124],
            'hex uppercase digits' => ['0x7C', 124],
            'hex none'             => ['0x0', 0],
            // Decimal is how the damage *suffix* logs it, and is accepted so the parse survives a format change
            'decimal'      => ['32', 32],
            'decimal zero' => ['0', 0],
            'nil'          => ['nil', 0],
        ];
    }
}
