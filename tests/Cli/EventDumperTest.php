<?php

namespace Wotuu\WowCombatLog\Tests\Cli;

use Carbon\Exceptions\InvalidFormatException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Wotuu\WowCombatLog\Cli\EventDumper;
use Wotuu\WowCombatLog\CombatLogEntry;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\Tests\Cli\Fixtures\DumpChild;

final class EventDumperTest extends TestCase
{
    private const string UNIT_DIED_EVENT = '5/15/2024 21:20:13.0450  UNIT_DIED,0000000000000000,nil,0x80000000,0x80000000,Creature-0-4242-1754-18905-36830-000045142C,"Wrathbone Laborer",0xa48,0x0,0';

    private const string YEARLESS_UNIT_DIED_EVENT = '5/15 21:20:13.045  UNIT_DIED,0000000000000000,nil,0x80000000,0x80000000,Creature-0-4242-1754-18905-36830-000045142C,"Wrathbone Laborer",0xa48,0x0,0';

    private const string ADVANCED_SPELL_DAMAGE_EVENT = '3/25/2026 10:38:29.4491  SPELL_DAMAGE,Creature-0-4241-2526-8814-197398-000343ACE6,"Hungry Lasher",0xa48,0x80000000,Creature-0-4241-2526-8814-197398-000343ACE6,"Hungry Lasher",0xa48,0x80000000,188389,"Flame Shock",0x4,Creature-0-4241-2526-8814-197398-000343ACE6,0000000000000000,291718,446020,2494,698,4052,414,0,0,0,250000,250000,0,1801.07,-3077.86,2097,5.2480,247,17716,20000,500,4,44,55,66,1,nil,nil,ST';

    #[Test]
    #[Group('Cli')]
    public function dumpEvent_givenNull_returnsNullEvent(): void
    {
        // Arrange
        $dumper = new EventDumper();

        // Act
        $result = $dumper->dumpEvent(null);

        // Assert
        Assert::assertSame('{"event":null}', $result);
    }

    #[Test]
    #[Group('Cli')]
    public function dumpEvent_givenUnitDiedEvent_returnsEveryGetterInDocumentedOrder(): void
    {
        // Arrange
        $event  = new CombatLogEntry(self::UNIT_DIED_EVENT)->parseEvent([], CombatLogVersion::RETAIL_10_1_0);
        $dumper = new EventDumper();

        // Act
        $result = $dumper->dumpEvent($event);

        // Assert
        Assert::assertSame(
            '{"event":"UnitDied","getCombatLogVersion":20010001000,' .
            '"getTimestamp":{"raw":"5/15/2024 21:20:13.0450","iso":"2024-05-15T21:20:13.045"},' .
            '"getEventName":"UNIT_DIED",' .
            '"getRawEvent":"5/15/2024 21:20:13.0450  UNIT_DIED,0000000000000000,nil,0x80000000,0x80000000,Creature-0-4242-1754-18905-36830-000045142C,\"Wrathbone Laborer\",0xa48,0x0,0",' .
            '"getOptionalParameterCount":0,' .
            '"getGenericData":{"class":"GenericDataAll","getSourceGuidRaw":"0000000000000000","getSourceGuid":null,"getSourceName":"nil","getSourceFlags":"0x80000000","getSourceRaidFlags":"0x80000000",' .
            '"getDestGuidRaw":"Creature-0-4242-1754-18905-36830-000045142C",' .
            '"getDestGuid":{"class":"Creature","getGuid":"Creature-0-4242-1754-18905-36830-000045142C","getUnitType":"Creature","getUnknown1":0,"getServerId":4242,"getInstanceId":1754,"getZoneUID":18905,"getId":36830,"getSpawnUID":"000045142C"},' .
            '"getDestName":"Wrathbone Laborer","getDestFlags":"0xa48","getDestRaidFlags":"0x0","getParameterCount":8,"getOptionalParameterCount":0},' .
            '"isUnconsciousOnDeath":false,"getParameterCount":9}',
            $result,
        );
    }

    #[Test]
    #[Group('Cli')]
    public function dumpEvent_givenAdvancedEvent_rendersFloatsAsShortestRoundTrip(): void
    {
        // Arrange
        $event  = new CombatLogEntry(self::ADVANCED_SPELL_DAMAGE_EVENT)->parseEvent([], CombatLogVersion::RETAIL_12_2_0);
        $dumper = new EventDumper();

        // Act
        $result = $dumper->dumpEvent($event);

        // Assert
        Assert::assertStringContainsString('"getPositionX":3077.86,"getPositionY":1801.07,"getUiMapId":2097,"getFacing":5.248,', $result);
    }

    #[Test]
    #[Group('Cli')]
    public function dumpEvent_givenTimestampWithoutYear_returnsRawTimestampWithoutIso(): void
    {
        // Arrange
        $event  = new CombatLogEntry(self::YEARLESS_UNIT_DIED_EVENT)->parseEvent([], CombatLogVersion::RETAIL_10_1_0);
        $dumper = new EventDumper();

        // Act
        $result = $dumper->dumpEvent($event);

        // Assert
        Assert::assertStringContainsString('"getTimestamp":{"raw":"5/15 21:20:13.045","iso":null}', $result);
    }

    #[Test]
    #[Group('Cli')]
    public function dumpError_givenNamespacedException_returnsShortClassName(): void
    {
        // Arrange
        $dumper = new EventDumper();

        // Act
        $result = $dumper->dumpError(new InvalidFormatException('Bad timestamp'));

        // Assert
        Assert::assertSame('{"error":"InvalidFormatException"}', $result);
    }

    #[Test]
    #[Group('Cli')]
    public function encodeValue_givenObjectWithParentClass_returnsGettersParentFirstWithoutArgumentsAndErrorsInline(): void
    {
        // Arrange
        $dumper = new EventDumper();

        // Act
        $result = $dumper->encodeValue(new DumpChild());

        // Assert
        Assert::assertSame(
            '{"class":"DumpChild","getFirst":"child","isSecond":true,"hasThird":3,"getWithOptionalArgument":4,"getThrowing":{"error":"LogicException"}}',
            $result,
        );
    }

    #[Test]
    #[Group('Cli')]
    public function encodeValue_givenIntegerAbove2Pow53_returnsExactDigits(): void
    {
        // Arrange
        $dumper = new EventDumper();

        // Act
        $result = $dumper->encodeValue(PHP_INT_MAX);

        // Assert
        Assert::assertSame('9223372036854775807', $result);
    }

    #[Test]
    #[Group('Cli')]
    public function encodeValue_givenString_escapesOnlyQuotesBackslashesAndControlCharacters(): void
    {
        // Arrange
        $dumper = new EventDumper();

        // Act
        $result = $dumper->encodeValue("a/é\"\\\n\x01\u{2028}");

        // Assert
        Assert::assertSame("\"a/é\\\"\\\\\\n\\u0001\u{2028}\"", $result);
    }

    #[Test]
    #[Group('Cli')]
    public function encodeValue_givenListAndAssociativeArrays_returnsArraysAndObjectsInInsertionOrder(): void
    {
        // Arrange
        $dumper = new EventDumper();

        // Act
        $result = $dumper->encodeValue(['b' => 1, 'a' => [1, 2], 5 => []]);

        // Assert
        Assert::assertSame('{"b":1,"a":[1,2],"5":[]}', $result);
    }

    #[Test]
    #[Group('Cli')]
    #[DataProvider('encodeFloat_givenFloat_returnsRustDisplayRendering_DataProvider')]
    public function encodeFloat_givenFloat_returnsRustDisplayRendering(float $value, string $expected): void
    {
        // Arrange
        $dumper = new EventDumper();

        // Act
        $result = $dumper->encodeFloat($value);

        // Assert
        Assert::assertSame($expected, $result);
    }

    /**
     * @return array<string, array{float, string}>
     */
    public static function encodeFloat_givenFloat_returnsRustDisplayRendering_DataProvider(): array
    {
        return [
            'integral value has no fraction'   => [1.0, '1'],
            'negative fraction'                => [-3077.86, '-3077.86'],
            'shortest round-trip'              => [0.1 + 0.2, '0.30000000000000004'],
            'large value has no exponent'      => [1.0e25, '10000000000000000000000000'],
            'small value has no exponent'      => [1.5e-7, '0.00000015'],
            'positive zero'                    => [0.0, '0'],
            'negative zero keeps its sign'     => [-0.0, '-0'],
            'not a number is a string'         => [NAN, '"NaN"'],
            'negative infinity is a string'    => [-INF, '"-inf"'],
        ];
    }
}
