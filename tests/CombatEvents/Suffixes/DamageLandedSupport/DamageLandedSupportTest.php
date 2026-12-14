<?php

namespace Wotuu\WowCombatLog\Tests\CombatEvents\Suffixes\DamageLandedSupport;

use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLandedSupport\DamageLandedSupportInterface;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLandedSupport\V20\DamageLandedSupportV20;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLandedSupport\V22\DamageLandedSupportV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Wotuu\WowCombatLog\CombatLogVersion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DamageLandedSupportTest extends TestCase
{
    #[Test]
    #[Group('CombatLog')]
    #[Group('Suffix')]
    #[Group('DamageLandedSupport')]
    #[DataProvider('createFromEventName_givenCombatLogVersion_returnsCorrectSuffix_dataProvider')]
    public function createFromEventName_givenCombatLogVersion_returnsCorrectSuffix(
        int    $combatLogVersion,
        string $expectedClassName,
    ): void {
        // Arrange

        // Act
        $suffix = Suffix::createFromEventName($combatLogVersion, 'DAMAGE_LANDED_SUPPORT');

        // Assert
        $this->assertSame($expectedClassName, $suffix::class);
        $this->assertInstanceOf(DamageLandedSupportInterface::class, $suffix);
    }

    /**
     * @return array<int, mixed>
     */
    public static function createFromEventName_givenCombatLogVersion_returnsCorrectSuffix_dataProvider(): array
    {
        return [
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC,
                'expectedClassName' => DamageLandedSupportV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::RETAIL_10_1_0,
                'expectedClassName' => DamageLandedSupportV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::RETAIL_11_0_2,
                'expectedClassName' => DamageLandedSupportV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::RETAIL_11_0_5,
                'expectedClassName' => DamageLandedSupportV22::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC_TBC_2_5_5,
                'expectedClassName' => DamageLandedSupportV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC_SOD_1_15_5,
                'expectedClassName' => DamageLandedSupportV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC_SOD_1_15_6,
                'expectedClassName' => DamageLandedSupportV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC_SOD_1_15_7,
                'expectedClassName' => DamageLandedSupportV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::RETAIL_12_0_5,
                'expectedClassName' => DamageLandedSupportV22::class,
            ],
        ];
    }
}
