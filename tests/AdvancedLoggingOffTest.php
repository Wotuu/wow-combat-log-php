<?php

namespace Wotuu\WowCombatLog\Tests;

use Wotuu\WowCombatLog\CombatEvents\Advanced\AdvancedDataBuilder;
use Wotuu\WowCombatLog\CombatEvents\AdvancedCombatLogEvent;
use Wotuu\WowCombatLog\CombatEvents\CombatLogEvent;
use Wotuu\WowCombatLog\CombatEvents\Prefixes\Range;
use Wotuu\WowCombatLog\CombatEvents\Prefixes\Swing;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\CastSuccess;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Damage\V20\DamageV20;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Damage\V22\DamageV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\DamageSupport\V22\DamageSupportV22;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Drain;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Heal;
use Wotuu\WowCombatLog\CombatEvents\Suffixes\Leech;
use Wotuu\WowCombatLog\CombatLogEntry;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V20\DamageShieldV20;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V22\DamageShieldV22;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V9\DamageShieldV9;
use Wotuu\WowCombatLog\SpecialEvents\DamageShield\Versions\V9SoD\DamageShieldV9SoD;
use Wotuu\WowCombatLog\SpecialEvents\DamageSplit\Versions\V20\DamageSplitV20;
use Wotuu\WowCombatLog\SpecialEvents\DamageSplit\Versions\V22\DamageSplitV22;
use Wotuu\WowCombatLog\SpecialEvents\DamageSplit\Versions\V9SoD\DamageSplitV9SoD;
use Wotuu\WowCombatLog\SpecialEvents\EnvironmentalDamage\Versions\V20\EnvironmentalDamageV20;
use Wotuu\WowCombatLog\SpecialEvents\EnvironmentalDamage\Versions\V22\EnvironmentalDamageV22;
use Wotuu\WowCombatLog\SpecialEvents\EnvironmentalDamage\Versions\V9\EnvironmentalDamageV9;
use Wotuu\WowCombatLog\SpecialEvents\EnvironmentalDamage\Versions\V9SoD\EnvironmentalDamageV9SoD;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Carbon\Carbon;
use InvalidArgumentException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Lines written with advanced logging off in the game's settings: without the advanced data block, or with a block
 * that holds zeros, which is what several Classic clients write.
 */
#[Group('CombatLog')]
#[Group('AdvancedLoggingOff')]
final class AdvancedLoggingOffTest extends TestCase
{
    private const string PLAYER_TO_CREATURE = 'Player-1234-0ABCDEF0,"Somebody-Realm-EU",0x511,0x0,Creature-0-1234-43-567-1001-00000ABCDE,"Test Dummy",0x10a48,0x0';

    private const string SPELL = '5176,"Test Bolt",0x8';

    // A distinct value in every number, so reading one field from a neighbour's position cannot pass
    private const string DAMAGE = '40,53,12,8,3,4,5';

    /**
     * @param class-string $expectedPrefixClassName
     * @param class-string $expectedSuffixClassName
     */
    #[Test]
    #[DataProvider('parseEvent_givenADamageEventWithoutAdvancedData_returnsEveryDamageField_dataProvider')]
    public function parseEvent_givenADamageEventWithoutAdvancedData_returnsEveryDamageField(
        int     $combatLogVersion,
        string  $rawEvent,
        string  $expectedPrefixClassName,
        string  $expectedSuffixClassName,
        bool    $expectedCritical,
        bool    $expectedGlancing,
        bool    $expectedCrushing,
        ?string $expectedDamageType,
    ): void {
        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        self::assertIsPlainEvent($result);
        Assert::assertInstanceOf($expectedPrefixClassName, $result->getPrefix());
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(DamageV20::class, $suffix);
        Assert::assertSame($expectedSuffixClassName, $suffix::class);
        self::assertDamage($suffix, $expectedCritical, $expectedGlancing, $expectedCrushing);
        Assert::assertSame($expectedDamageType, $suffix instanceof DamageV22 ? $suffix->getDamageType() : null);
    }

    /**
     * @return array<string, array{0: int, 1: string, 2: class-string, 3: class-string, 4: bool, 5: bool, 6: bool, 7: string|null}>
     */
    public static function parseEvent_givenADamageEventWithoutAdvancedData_returnsEveryDamageField_dataProvider(): array
    {
        $swing = static fn(string $flags): string => sprintf('SWING_DAMAGE,%s,%s,%s', self::PLAYER_TO_CREATURE, self::DAMAGE, $flags);
        $spell = static fn(string $eventName, string $flags): string => sprintf('%s,%s,%s,%s,%s', $eventName, self::PLAYER_TO_CREATURE, self::SPELL, self::DAMAGE, $flags);

        $rows = [];
        foreach (['Forever' => CombatLogVersion::FOREVER_1_60_1, 'Retail' => CombatLogVersion::getLatestRetail()] as $client => $combatLogVersion) {
            $rows[sprintf('%s SWING_DAMAGE glancing', $client)] = [$combatLogVersion, $swing('nil,1,nil'), Swing::class, DamageV22::class, false, true, false, null];
            $rows[sprintf('%s RANGE_DAMAGE crushing', $client)] = [$combatLogVersion, $spell('RANGE_DAMAGE', 'nil,nil,1,ST'), Range::class, DamageV22::class, false, false, true, 'ST'];
            $rows[sprintf('%s SPELL_DAMAGE critical', $client)] = [$combatLogVersion, $spell('SPELL_DAMAGE', '1,nil,nil,AOE'), Range::class, DamageV22::class, true, false, false, 'AOE'];
            $rows[sprintf('%s SPELL_PERIODIC_DAMAGE', $client)] = [$combatLogVersion, $spell('SPELL_PERIODIC_DAMAGE', 'nil,nil,nil,ST'), Range::class, DamageV22::class, false, false, false, 'ST'];
        }

        // This client writes no damage type
        $rows['Classic SWING_DAMAGE glancing'] = [CombatLogVersion::CLASSIC, $swing('nil,1,nil'), Swing::class, DamageV20::class, false, true, false, null];
        $rows['Classic RANGE_DAMAGE crushing'] = [CombatLogVersion::CLASSIC, $spell('RANGE_DAMAGE', 'nil,nil,1'), Range::class, DamageV20::class, false, false, true, null];
        $rows['Classic SPELL_DAMAGE critical'] = [CombatLogVersion::CLASSIC, $spell('SPELL_DAMAGE', '1,nil,nil'), Range::class, DamageV20::class, true, false, false, null];
        $rows['Classic SPELL_PERIODIC_DAMAGE'] = [CombatLogVersion::CLASSIC, $spell('SPELL_PERIODIC_DAMAGE', 'nil,nil,nil'), Range::class, DamageV20::class, false, false, false, null];

        return $rows;
    }

    #[Test]
    #[DataProvider('parseEvent_givenAnEventWithoutAdvancedData_dataProvider')]
    public function parseEvent_givenASpellDamageSupportWithoutAdvancedData_returnsEveryDamageField(int $combatLogVersion): void
    {
        // Arrange
        $rawEvent = sprintf('SPELL_DAMAGE_SUPPORT,%s,%s,%s,1,nil,nil,Player-1234-0FEDCBA0', self::PLAYER_TO_CREATURE, self::SPELL, self::DAMAGE);

        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        self::assertIsPlainEvent($result);
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(DamageSupportV22::class, $suffix);
        self::assertDamage($suffix, true, false, false);
        Assert::assertSame('Player-1234-0FEDCBA0', $suffix->getSupportGuid()?->getGuid());
    }

    #[Test]
    #[DataProvider('parseEvent_givenAnEventWithoutAdvancedData_dataProvider')]
    public function parseEvent_givenAHealEventWithoutAdvancedData_returnsEveryHealField(int $combatLogVersion): void
    {
        foreach (['SPELL_HEAL' => ['1', true], 'SPELL_PERIODIC_HEAL' => ['nil', false]] as $eventName => [$critical, $expectedCritical]) {
            // Arrange
            $rawEvent = sprintf('%s,%s,%s,61,72,13,4,%s', $eventName, self::PLAYER_TO_CREATURE, self::SPELL, $critical);

            // Act
            $result = self::parse($rawEvent, $combatLogVersion);

            // Assert
            self::assertIsPlainEvent($result);
            $suffix = $result->getSuffix();
            Assert::assertInstanceOf(Heal::class, $suffix);
            Assert::assertSame(61, $suffix->getAmount());
            Assert::assertSame(72, $suffix->getBaseAmount());
            Assert::assertSame(13, $suffix->getOverHealing());
            Assert::assertSame(4, $suffix->getAbsorbed());
            Assert::assertSame($expectedCritical, $suffix->isCritical());
        }
    }

    #[Test]
    #[DataProvider('parseEvent_givenAnEventWithoutAdvancedData_dataProvider')]
    public function parseEvent_givenASpellPeriodicDrainWithoutAdvancedData_returnsEveryDrainField(int $combatLogVersion): void
    {
        // Arrange
        $rawEvent = sprintf('SPELL_PERIODIC_DRAIN,%s,%s,50,27,3,1000', self::PLAYER_TO_CREATURE, self::SPELL);

        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        self::assertIsPlainEvent($result);
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(Drain::class, $suffix);
        Assert::assertSame(50, $suffix->getAmount());
        Assert::assertSame(27, $suffix->getPowerType());
        Assert::assertSame(3, $suffix->getExtraAmount());
        Assert::assertSame(1000, $suffix->getMaxPower());
    }

    #[Test]
    #[DataProvider('parseEvent_givenAnEventWithoutAdvancedData_dataProvider')]
    public function parseEvent_givenASpellPeriodicLeechWithoutAdvancedData_returnsEveryLeechField(int $combatLogVersion): void
    {
        // Arrange
        $rawEvent = sprintf('SPELL_PERIODIC_LEECH,%s,%s,51,28,4,1000', self::PLAYER_TO_CREATURE, self::SPELL);

        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        self::assertIsPlainEvent($result);
        $suffix = $result->getSuffix();
        Assert::assertSame(Leech::class, $suffix::class);
        Assert::assertInstanceOf(Leech::class, $suffix);
        Assert::assertSame(51, $suffix->getAmount());
        Assert::assertSame(28, $suffix->getPowerType());
        Assert::assertSame(4, $suffix->getExtraAmount());
    }

    #[Test]
    #[DataProvider('parseEvent_givenAnEventWithoutAdvancedData_dataProvider')]
    public function parseEvent_givenASpellCastSuccessWithoutAdvancedData_returnsTheSpell(int $combatLogVersion): void
    {
        // Arrange
        $rawEvent = sprintf('SPELL_CAST_SUCCESS,%s,%s', self::PLAYER_TO_CREATURE, self::SPELL);

        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        self::assertIsPlainEvent($result);
        Assert::assertInstanceOf(CastSuccess::class, $result->getSuffix());
        $prefix = $result->getPrefix();
        Assert::assertInstanceOf(Range::class, $prefix);
        Assert::assertSame(5176, $prefix->getSpellId());
        Assert::assertSame('Test Bolt', $prefix->getSpellName());
        Assert::assertSame('0x8', $prefix->getSpellSchool());
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function parseEvent_givenAnEventWithoutAdvancedData_dataProvider(): array
    {
        return [
            'Forever' => [CombatLogVersion::FOREVER_1_60_1],
            'Retail'  => [CombatLogVersion::getLatestRetail()],
        ];
    }

    /**
     * @param class-string $expectedClassName
     */
    #[Test]
    #[DataProvider('parseEvent_givenASpecialDamageEvent_dataProvider')]
    public function parseEvent_givenASpecialDamageEventWithoutAdvancedData_returnsTheEvent(
        int    $combatLogVersion,
        string $eventName,
        string $parametersBefore,
        string $parametersAfter,
        string $expectedClassName,
    ): void {
        // Arrange
        $rawEvent = sprintf('%s,%s,%s', $eventName, $parametersBefore, $parametersAfter);

        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        Assert::assertNotNull($result);
        Assert::assertSame($expectedClassName, $result::class);
    }

    /**
     * @param class-string $expectedClassName
     */
    #[Test]
    #[DataProvider('parseEvent_givenASpecialDamageEvent_dataProvider')]
    public function createFromEventName_givenASpecialDamageEventWithPartOfTheAdvancedData_throws(
        int    $combatLogVersion,
        string $eventName,
        string $parametersBefore,
        string $parametersAfter,
        string $expectedClassName,
    ): void {
        // Arrange
        $parameters = explode(',', sprintf('%s,0,%s', $parametersBefore, $parametersAfter));

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('Invalid parameter count for %s', $expectedClassName));

        // Act
        SpecialEvent::createFromEventName($combatLogVersion, Carbon::now(), $eventName, $parameters, '');
    }

    /**
     * @return array<string, array{0: int, 1: string, 2: string, 3: string, 4: class-string}>
     */
    public static function parseEvent_givenASpecialDamageEvent_dataProvider(): array
    {
        $spell       = sprintf('%s,%s', self::PLAYER_TO_CREATURE, self::SPELL);
        $damage      = sprintf('%s,nil,nil,nil', self::DAMAGE);
        $typedDamage = sprintf('%s,AOE', $damage);
        $fall        = sprintf('Falling,%s', $damage);

        return [
            'Forever DAMAGE_SPLIT'               => [CombatLogVersion::FOREVER_1_60_1, 'DAMAGE_SPLIT', $spell, $typedDamage, DamageSplitV22::class],
            'Retail DAMAGE_SPLIT'                => [CombatLogVersion::getLatestRetail(), 'DAMAGE_SPLIT', $spell, $typedDamage, DamageSplitV22::class],
            'Retail 10.1.0 DAMAGE_SPLIT'         => [CombatLogVersion::RETAIL_10_1_0, 'DAMAGE_SPLIT', $spell, $damage, DamageSplitV20::class],
            'Classic DAMAGE_SPLIT'               => [CombatLogVersion::CLASSIC, 'DAMAGE_SPLIT', $spell, $damage, DamageSplitV20::class],
            'SoD DAMAGE_SPLIT'                   => [CombatLogVersion::CLASSIC_SOD_1_15_5, 'DAMAGE_SPLIT', $spell, $typedDamage, DamageSplitV9SoD::class],
            'Forever DAMAGE_SHIELD'              => [CombatLogVersion::FOREVER_1_60_1, 'DAMAGE_SHIELD', $spell, $typedDamage, DamageShieldV22::class],
            'Retail DAMAGE_SHIELD'               => [CombatLogVersion::getLatestRetail(), 'DAMAGE_SHIELD', $spell, $typedDamage, DamageShieldV22::class],
            'Retail 10.1.0 DAMAGE_SHIELD'        => [CombatLogVersion::RETAIL_10_1_0, 'DAMAGE_SHIELD', $spell, $damage, DamageShieldV20::class],
            'Classic DAMAGE_SHIELD'              => [CombatLogVersion::CLASSIC, 'DAMAGE_SHIELD', $spell, $damage, DamageShieldV9::class],
            'SoD DAMAGE_SHIELD'                  => [CombatLogVersion::CLASSIC_SOD_1_15_5, 'DAMAGE_SHIELD', $spell, $typedDamage, DamageShieldV9SoD::class],
            'Forever ENVIRONMENTAL_DAMAGE'       => [CombatLogVersion::FOREVER_1_60_1, 'ENVIRONMENTAL_DAMAGE', self::PLAYER_TO_CREATURE, $fall, EnvironmentalDamageV22::class],
            'Retail ENVIRONMENTAL_DAMAGE'        => [CombatLogVersion::getLatestRetail(), 'ENVIRONMENTAL_DAMAGE', self::PLAYER_TO_CREATURE, $fall, EnvironmentalDamageV22::class],
            'Retail 10.1.0 ENVIRONMENTAL_DAMAGE' => [CombatLogVersion::RETAIL_10_1_0, 'ENVIRONMENTAL_DAMAGE', self::PLAYER_TO_CREATURE, $fall, EnvironmentalDamageV20::class],
            'Classic ENVIRONMENTAL_DAMAGE'       => [CombatLogVersion::CLASSIC, 'ENVIRONMENTAL_DAMAGE', self::PLAYER_TO_CREATURE, $fall, EnvironmentalDamageV9::class],
            'SoD ENVIRONMENTAL_DAMAGE'           => [CombatLogVersion::CLASSIC_SOD_1_15_5, 'ENVIRONMENTAL_DAMAGE', self::PLAYER_TO_CREATURE, $fall, EnvironmentalDamageV9SoD::class],
        ];
    }

    #[Test]
    #[DataProvider('parseEvent_givenARegisteredVersion_dataProvider')]
    public function parseEvent_givenTheMostParametersAnEventHasWithoutAdvancedData_returnsAPlainEvent(int $combatLogVersion): void
    {
        // Arrange
        $rawEvent = sprintf('SPELL_DAMAGE_SUPPORT,%s,%s,%s,nil,nil,nil,Player-1234-0FEDCBA0', self::PLAYER_TO_CREATURE, self::SPELL, self::DAMAGE);

        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        self::assertIsPlainEvent($result);
    }

    #[Test]
    #[DataProvider('parseEvent_givenARegisteredVersion_dataProvider')]
    public function parseEvent_givenTheFewestParametersAnEventHasWithAdvancedData_returnsAnAdvancedEvent(int $combatLogVersion): void
    {
        // Arrange
        $rawEvent = sprintf('SPELL_CAST_SUCCESS,%s,%s,%s', self::PLAYER_TO_CREATURE, self::SPELL, self::advancedDataOfZeros($combatLogVersion));

        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        Assert::assertInstanceOf(AdvancedCombatLogEvent::class, $result);
    }

    #[Test]
    #[DataProvider('parseEvent_givenARegisteredVersion_dataProvider')]
    public function parseEvent_givenAdvancedDataOfZeros_returnsNoUnitAndEveryDamageField(int $combatLogVersion): void
    {
        // Arrange
        $rawEvent = sprintf('SPELL_DAMAGE,%s,%s,%s,%s,1,nil,nil', self::PLAYER_TO_CREATURE, self::SPELL, self::advancedDataOfZeros($combatLogVersion), self::DAMAGE);

        // Act
        $result = self::parse($rawEvent, $combatLogVersion);

        // Assert
        Assert::assertInstanceOf(AdvancedCombatLogEvent::class, $result);
        $advancedData = $result->getAdvancedData();
        Assert::assertNull($advancedData->getInfoGuid());
        Assert::assertNull($advancedData->getOwnerGuid());
        Assert::assertSame(0, $advancedData->getMaxHP());
        Assert::assertSame([-1], $advancedData->getPowerType());
        Assert::assertSame(1414, $advancedData->getUiMapId());
        Assert::assertSame(0, $advancedData->getLevel());
        $suffix = $result->getSuffix();
        Assert::assertInstanceOf(DamageV20::class, $suffix);
        self::assertDamage($suffix, true, false, false);
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function parseEvent_givenARegisteredVersion_dataProvider(): array
    {
        $rows = [];
        foreach (array_keys(CombatLogVersion::ALL) as $combatLogVersion) {
            $rows[sprintf('version %d', $combatLogVersion)] = [$combatLogVersion];
        }

        return $rows;
    }

    private static function parse(string $eventData, int $combatLogVersion): mixed
    {
        return new CombatLogEntry(sprintf('1/2/2026 12:00:01.000-5  %s', $eventData))->parseEvent([], $combatLogVersion);
    }

    /**
     * No unit, no power type and no position: only the map id is filled in.
     */
    private static function advancedDataOfZeros(int $combatLogVersion): string
    {
        $zerosBeforePowerType = AdvancedDataBuilder::create($combatLogVersion)->getParameterCount() - 11;

        return sprintf('0000000000000000,0000000000000000,%s-1,0,0,0,0.00,0.00,1414,0.0000,0', str_repeat('0,', $zerosBeforePowerType));
    }

    /**
     * @phpstan-assert CombatLogEvent $event
     */
    private static function assertIsPlainEvent(mixed $event): void
    {
        Assert::assertInstanceOf(CombatLogEvent::class, $event);
        Assert::assertNotInstanceOf(AdvancedCombatLogEvent::class, $event);
        Assert::assertSame('Player-1234-0ABCDEF0', $event->getGenericData()->getSourceGuid()?->getGuid());
        Assert::assertSame('Test Dummy', $event->getGenericData()->getDestName());
    }

    private static function assertDamage(DamageV20 $suffix, bool $expectedCritical, bool $expectedGlancing, bool $expectedCrushing): void
    {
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
    }
}
