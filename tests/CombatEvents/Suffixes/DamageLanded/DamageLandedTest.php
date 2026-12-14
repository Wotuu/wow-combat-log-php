<?php

namespace Wotuu\WowCombatLog\Tests\CombatEvents\Suffixes\DamageLanded;

use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLanded\DamageLandedInterface;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLanded\V20\DamageLandedV20;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLanded\V22\DamageLandedV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Suffix;
use Wotuu\WowCombatLog\CombatLogVersion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DamageLandedTest extends TestCase
{
    #[Test]
    #[Group('CombatLog')]
    #[Group('Suffix')]
    #[Group('DamageLanded')]
    #[DataProvider('createFromEventName_givenCombatLogVersion_returnsCorrectSuffix_dataProvider')]
    public function createFromEventName_givenCombatLogVersion_returnsCorrectSuffix(
        int    $combatLogVersion,
        string $expectedClassName,
    ): void {
        // Arrange

        // Act
        $suffix = Suffix::createFromEventName($combatLogVersion, 'DAMAGE_LANDED');

        // Assert
        $this->assertSame($expectedClassName, $suffix::class);
        $this->assertInstanceOf(DamageLandedInterface::class, $suffix);
    }

    /**
     * @return array<int, mixed>
     */
    public static function createFromEventName_givenCombatLogVersion_returnsCorrectSuffix_dataProvider(): array
    {
        return [
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC,
                'expectedClassName' => DamageLandedV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::RETAIL_10_1_0,
                'expectedClassName' => DamageLandedV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::RETAIL_11_0_2,
                'expectedClassName' => DamageLandedV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::RETAIL_11_0_5,
                'expectedClassName' => DamageLandedV22::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC_TBC_2_5_5,
                'expectedClassName' => DamageLandedV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC_SOD_1_15_5,
                'expectedClassName' => DamageLandedV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC_SOD_1_15_6,
                'expectedClassName' => DamageLandedV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::CLASSIC_SOD_1_15_7,
                'expectedClassName' => DamageLandedV20::class,
            ],
            [
                'combatLogVersion'  => CombatLogVersion::RETAIL_12_0_5,
                'expectedClassName' => DamageLandedV22::class,
            ],
        ];
    }
}
