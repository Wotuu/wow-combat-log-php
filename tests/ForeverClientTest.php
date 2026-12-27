<?php

namespace Wotuu\WowCombatLog\Tests;

use Wotuu\WowCombatLog\BaseEvent;
use Wotuu\WowCombatLog\CombatEvents\Advanced\Versions\V22\AdvancedDataV22;
use Wotuu\WowCombatLog\CombatEvents\AdvancedCombatLogEvent;
use Wotuu\WowCombatLog\CombatEvents\CombatLogEvent;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\CastSuccess;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Damage\V22\DamageV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageLanded\V22\DamageLandedV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Drain;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Energize\V22\EnergizeV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Heal;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Missed\V22\MissedV22;
use Wotuu\WowCombatLog\CombatLogEntry;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\Guid\MissType\Absorb;
use Wotuu\WowCombatLog\Guid\MissType\Block;
use Wotuu\WowCombatLog\Guid\MissType\Immune;
use Wotuu\WowCombatLog\Guid\MissType\Parry;
use Wotuu\WowCombatLog\Guid\MissType\Resist;
use Wotuu\WowCombatLog\SpecialEvents\CombatLogVersion as CombatLogVersionEvent;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V22\DamageShieldV22;
use Wotuu\WowCombatLog\SpecialEvents\EnvironmentalDamage\Versions\V22\EnvironmentalDamageV22;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The events of the WoW: Forever client, each parsed with the version its header line selects.
 */
#[Group('CombatLog')]
#[Group('CombatLogVersion')]
final class ForeverClientTest extends TestCase
{
    private const string HEADER = '1/2/2026 12:00:00.000-5  COMBAT_LOG_VERSION,22,ADVANCED_LOG_ENABLED,%d,BUILD_VERSION,1.60.1,PROJECT_ID,18';

    private const string PLAYER_TO_CREATURE = 'Player-1234-0ABCDEF0,"Somebody-Realm-EU",0x511,0x0,Creature-0-1234-43-567-1001-00000ABCDE,"Test Dummy",0x10a48,0x0';

    private const string PLAYER_TO_ITSELF = 'Player-1234-0ABCDEF0,"Somebody-Realm-EU",0x511,0x0,Player-1234-0ABCDEF0,"Somebody-Realm-EU",0x511,0x0';

    // A distinct value in every field, so reading one field from a neighbour's position cannot pass
    private const string ADVANCED_DATA = 'Pet-0-1234-43-567-1002-0100ABCDEF,Player-1234-0ABCDEF0,501,702,103,24,605,6,7,95,3|4,47|5,100|8,25|2,-101.25,202.50,1414,1.2345,13';

    #[Test]
    #[DataProvider('parseEvent_givenTheHeaderOfTheForeverClient_returnsItsRegisteredVersion_dataProvider')]
    public function parseEvent_givenTheHeaderOfTheForeverClient_returnsItsRegisteredVersion(int $advancedLogEnabled): void
    {
        // Arrange
        $combatLogEntry = new CombatLogEntry(sprintf(self::HEADER, $advancedLogEnabled));

        // Act
        $result = $combatLogEntry->parseEvent();

        // Assert
        Assert::assertInstanceOf(CombatLogVersionEvent::class, $result);
        Assert::assertSame(CombatLogVersion::FOREVER_1_60_1, $result->getVersionLong());
        Assert::assertTrue(CombatLogVersion::isRegistered($result->getVersionLong()));
        Assert::assertSame('1.60.1', $result->getBuildVersion());
        Assert::assertSame(18, $result->getProjectID());
        Assert::assertSame($advancedLogEnabled === 1, $result->isAdvancedLogEnabled());
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function parseEvent_givenTheHeaderOfTheForeverClient_returnsItsRegisteredVersion_dataProvider(): array
    {
        return [
            'advanced logging off' => [0],
            'advanced logging on'  => [1],
        ];
    }

    /**
     * The header's advanced logging flag does not choose the layout: a line with the advanced data is an advanced event
     * whatever the flag says.
     */
    #[Test]
    #[DataProvider('parseEvent_givenTheHeaderOfTheForeverClient_returnsItsRegisteredVersion_dataProvider')]
    public function parseEvent_givenASpellCastSuccess_returnsEveryAdvancedDataField(int $advancedLogEnabled): void
    {
        // Arrange
        $rawEvent = sprintf('1/2/2026 12:00:01.000-5  SPELL_CAST_SUCCESS,%s,768,"Test Form",0x1,%s', self::PLAYER_TO_CREATURE, self::ADVANCED_DATA);

        // Act
        $result = self::parseAfterHeader($rawEvent, $advancedLogEnabled);

        // Assert
        Assert::assertInstanceOf(AdvancedCombatLogEvent::class, $result);
        Assert::assertInstanceOf(CastSuccess::class, $result->getSuffix());
        $advancedData = $result->getAdvancedData();
        Assert::assertInstanceOf(AdvancedDataV22::class, $advancedData);
        Assert::assertSame('Pet-0-1234-43-567-1002-0100ABCDEF', $advancedData->getInfoGuid()?->getGuid());
        Assert::assertSame('Player-1234-0ABCDEF0', $advancedData->getOwnerGuid()?->getGuid());
        Assert::assertSame(501, $advancedData->getCurrentHP());
        Assert::assertSame(702, $advancedData->getMaxHP());
        Assert::assertSame(103, $advancedData->getAttackPower());
        Assert::assertSame(24, $advancedData->getSpellPower());
        Assert::assertSame(605, $advancedData->getArmor());
        Assert::assertSame(6, $advancedData->getUnknown1());
        Assert::assertSame(7, $advancedData->getUnknown2());
        Assert::assertSame(95, $advancedData->getAbsorb());
        Assert::assertSame([3, 4], $advancedData->getPowerType());
        Assert::assertSame([47, 5], $advancedData->getCurrentPower());
        Assert::assertSame([100, 8], $advancedData->getMaxPower());
        Assert::assertSame([25, 2], $advancedData->getPowerCost());
        Assert::assertSame(-202.5, $advancedData->getPositionX());
        Assert::assertSame(-101.25, $advancedData->getPositionY());
        Assert::assertSame(1414, $advancedData->getUiMapId());
        Assert::assertSame(1.2345, $advancedData->getFacing());
        Assert::assertSame(13, $advancedData->getLevel());
    }

    /**
     * @param class-string<DamageV22> $expectedClassName
     */
    #[Test]
    #[DataProvider('parseEvent_givenADamageEvent_returnsEveryDamageField_dataProvider')]
    public function parseEvent_givenADamageEvent_returnsEveryDamageField(
        string  $rawEvent,
        string  $expectedClassName,
        bool    $expectedCritical,
        bool    $expectedGlancing,
        bool    $expectedCrushing,
        ?string $expectedDamageType,
    ): void {
        // Act
        $result = self::parseAfterHeader($rawEvent);

        // Assert
        Assert::assertInstanceOf(AdvancedCombatLogEvent::class, $result);
        Assert::assertInstanceOf(AdvancedDataV22::class, $result->getAdvancedData());
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(DamageV22::class, $suffix);
        Assert::assertSame($expectedClassName, $suffix::class);
        Assert::assertSame(40, $suffix->getAmount());
        Assert::assertSame(53, $suffix->getRawAmount());
        Assert::assertSame(12, $suffix->getOverKill());
        Assert::assertSame(8, $suffix->getSchool());
        Assert::assertSame(3, $suffix->getResisted());
        Assert::assertSame(4, $suffix->getBlocked());
        Assert::assertSame(5, $suffix->getAbsorbed());
        Assert::assertSame($expectedCritical, $suffix->isCritical());
        Assert::assertSame($expectedGlancing, $suffix->isGlancing());
        Assert::assertSame($expectedCrushing, $suffix->isCrushing());
        Assert::assertSame($expectedDamageType, $suffix->getDamageType());
    }

    /**
     * @return array<string, array{0: string, 1: class-string<DamageV22>, 2: bool, 3: bool, 4: bool, 5: string|null}>
     */
    public static function parseEvent_givenADamageEvent_returnsEveryDamageField_dataProvider(): array
    {
        $swing = static fn(string $eventName, string $flags): string => sprintf(
            '1/2/2026 12:00:01.000-5  %s,%s,%s,40,53,12,8,3,4,5,%s',
            $eventName,
            self::PLAYER_TO_CREATURE,
            self::ADVANCED_DATA,
            $flags,
        );
        $spell = static fn(string $eventName, string $flags): string => sprintf(
            '1/2/2026 12:00:01.000-5  %s,%s,5176,"Test Bolt",0x8,%s,40,53,12,8,3,4,5,%s',
            $eventName,
            self::PLAYER_TO_CREATURE,
            self::ADVANCED_DATA,
            $flags,
        );

        return [
            'SWING_DAMAGE glancing'        => [$swing('SWING_DAMAGE', 'nil,1,nil'), DamageV22::class, false, true, false, null],
            'SWING_DAMAGE_LANDED crushing' => [$swing('SWING_DAMAGE_LANDED', 'nil,nil,1'), DamageLandedV22::class, false, false, true, null],
            'RANGE_DAMAGE single target'   => [$spell('RANGE_DAMAGE', 'nil,nil,nil,ST'), DamageV22::class, false, false, false, 'ST'],
            'SPELL_DAMAGE area, critical'  => [$spell('SPELL_DAMAGE', '1,nil,nil,AOE'), DamageV22::class, true, false, false, 'AOE'],
            'SPELL_PERIODIC_DAMAGE'        => [$spell('SPELL_PERIODIC_DAMAGE', 'nil,nil,nil,ST'), DamageV22::class, false, false, false, 'ST'],
        ];
    }

    #[Test]
    #[DataProvider('parseEvent_givenAHealEvent_returnsEveryHealField_dataProvider')]
    public function parseEvent_givenAHealEvent_returnsEveryHealField(string $eventName, string $critical, bool $expectedCritical): void
    {
        // Arrange
        $rawEvent = sprintf('1/2/2026 12:00:01.000-5  %s,%s,774,"Test Heal",0x8,%s,61,72,13,4,%s', $eventName, self::PLAYER_TO_ITSELF, self::ADVANCED_DATA, $critical);

        // Act
        $result = self::parseAfterHeader($rawEvent);

        // Assert
        Assert::assertInstanceOf(AdvancedCombatLogEvent::class, $result);
        Assert::assertInstanceOf(AdvancedDataV22::class, $result->getAdvancedData());
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(Heal::class, $suffix);
        Assert::assertSame(61, $suffix->getAmount());
        Assert::assertSame(72, $suffix->getBaseAmount());
        Assert::assertSame(13, $suffix->getOverHealing());
        Assert::assertSame(4, $suffix->getAbsorbed());
        Assert::assertSame($expectedCritical, $suffix->isCritical());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function parseEvent_givenAHealEvent_returnsEveryHealField_dataProvider(): array
    {
        return [
            'SPELL_HEAL critical' => ['SPELL_HEAL', '1', true],
            'SPELL_PERIODIC_HEAL' => ['SPELL_PERIODIC_HEAL', 'nil', false],
        ];
    }

    #[Test]
    #[DataProvider('parseEvent_givenAnEnergizeEvent_returnsEveryEnergizeField_dataProvider')]
    public function parseEvent_givenAnEnergizeEvent_returnsEveryEnergizeField(string $eventName): void
    {
        // Arrange
        $rawEvent = sprintf('1/2/2026 12:00:01.000-5  %s,%s,2645,"Test Energize",0x1,%s,2.0000,1.0000,4,5', $eventName, self::PLAYER_TO_ITSELF, self::ADVANCED_DATA);

        // Act
        $result = self::parseAfterHeader($rawEvent);

        // Assert
        Assert::assertInstanceOf(AdvancedCombatLogEvent::class, $result);
        Assert::assertInstanceOf(AdvancedDataV22::class, $result->getAdvancedData());
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(EnergizeV22::class, $suffix);
        Assert::assertEquals(2, $suffix->getAmount());
        Assert::assertEquals(1, $suffix->getOverEnergize());
        Assert::assertSame(4, $suffix->getPowerType());
        Assert::assertSame(5, $suffix->getMaxPower());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function parseEvent_givenAnEnergizeEvent_returnsEveryEnergizeField_dataProvider(): array
    {
        return [
            'SPELL_ENERGIZE'          => ['SPELL_ENERGIZE'],
            'SPELL_PERIODIC_ENERGIZE' => ['SPELL_PERIODIC_ENERGIZE'],
        ];
    }

    #[Test]
    public function parseEvent_givenASpellDrain_returnsEveryDrainField(): void
    {
        // Arrange
        $rawEvent = sprintf('1/2/2026 12:00:01.000-5  SPELL_DRAIN,%s,5138,"Test Drain",0x20,%s,50,27,3,1000', self::PLAYER_TO_CREATURE, self::ADVANCED_DATA);

        // Act
        $result = self::parseAfterHeader($rawEvent);

        // Assert
        Assert::assertInstanceOf(AdvancedCombatLogEvent::class, $result);
        Assert::assertInstanceOf(AdvancedDataV22::class, $result->getAdvancedData());
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(Drain::class, $suffix);
        Assert::assertSame(50, $suffix->getAmount());
        Assert::assertSame(27, $suffix->getPowerType());
        Assert::assertSame(3, $suffix->getExtraAmount());
        Assert::assertSame(1000, $suffix->getMaxPower());
    }

    /**
     * @param class-string $expectedMissType
     */
    #[Test]
    #[DataProvider('parseEvent_givenAMissedEvent_returnsEveryMissedField_dataProvider')]
    public function parseEvent_givenAMissedEvent_returnsEveryMissedField(
        string $eventName,
        string $suffixParameters,
        string $expectedMissType,
        int    $expectedAmountMissed,
        int    $expectedAmountTotal,
        string $expectedDamageType,
    ): void {
        // Arrange
        $rawEvent = sprintf('1/2/2026 12:00:01.000-5  %s,%s,5176,"Test Bolt",0x8,%s', $eventName, self::PLAYER_TO_CREATURE, $suffixParameters);

        // Act
        $result = self::parseAfterHeader($rawEvent);

        // Assert
        Assert::assertInstanceOf(CombatLogEvent::class, $result);
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(MissedV22::class, $suffix);
        Assert::assertInstanceOf($expectedMissType, $suffix->getMissType());
        Assert::assertFalse($suffix->isOffHand());
        Assert::assertSame($expectedAmountMissed, $suffix->getAmountMissed());
        Assert::assertSame($expectedAmountTotal, $suffix->getAmountTotal());
        Assert::assertFalse($suffix->isCritical());
        Assert::assertSame($expectedDamageType, $suffix->getDamageType());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: class-string, 3: int, 4: int, 5: string}>
     */
    public static function parseEvent_givenAMissedEvent_returnsEveryMissedField_dataProvider(): array
    {
        return [
            'SPELL_MISSED without an amount' => ['SPELL_MISSED', 'PARRY,nil,ST', Parry::class, 0, 0, 'ST'],
            'SPELL_MISSED blocked'           => ['SPELL_MISSED', 'BLOCK,nil,14,ST', Block::class, 14, 0, 'ST'],
            'SPELL_MISSED resisted'          => ['SPELL_MISSED', 'RESIST,nil,15,ST', Resist::class, 15, 0, 'ST'],
            'SPELL_MISSED absorbed'          => ['SPELL_MISSED', 'ABSORB,nil,16,27,nil,AOE', Absorb::class, 16, 27, 'AOE'],
            'SPELL_PERIODIC_MISSED'          => ['SPELL_PERIODIC_MISSED', 'IMMUNE,nil,ST', Immune::class, 0, 0, 'ST'],
        ];
    }

    #[Test]
    public function parseEvent_givenADamageShield_returnsDamageShieldV22(): void
    {
        // Arrange
        $rawEvent = sprintf('1/2/2026 12:00:01.000-5  DAMAGE_SHIELD,%s,467,"Test Thorns",0x8,%s,3,3,-1,8,0,0,0,nil,nil,nil,AOE', self::PLAYER_TO_CREATURE, self::ADVANCED_DATA);

        // Act
        $result = self::parseAfterHeader($rawEvent);

        // Assert
        Assert::assertInstanceOf(DamageShieldV22::class, $result);
    }

    #[Test]
    public function parseEvent_givenEnvironmentalDamage_returnsEnvironmentalDamageV22(): void
    {
        // Arrange
        $rawEvent = sprintf('1/2/2026 12:00:01.000-5  ENVIRONMENTAL_DAMAGE,0000000000000000,nil,0x80000000,0x80000000,Player-1234-0ABCDEF0,"Somebody-Realm-EU",0x511,0x0,%s,Falling,31,31,0,1,0,0,0,nil,nil,nil', self::ADVANCED_DATA);

        // Act
        $result = self::parseAfterHeader($rawEvent);

        // Assert
        Assert::assertInstanceOf(EnvironmentalDamageV22::class, $result);
    }

    private static function parseAfterHeader(string $rawEvent, int $advancedLogEnabled = 1): ?BaseEvent
    {
        $header = new CombatLogEntry(sprintf(self::HEADER, $advancedLogEnabled))->parseEvent();
        Assert::assertInstanceOf(CombatLogVersionEvent::class, $header);

        return new CombatLogEntry($rawEvent)->parseEvent([], $header->getVersionLong());
    }
}
