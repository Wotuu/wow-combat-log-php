<?php

namespace Wotuu\WowCombatLog\Tests\CombatLogEntry;

use Wotuu\WowCombatLog\CombatLogEntry;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\ChallengeModeStart;
use Wotuu\WowCombatLog\SpecialEvents\ZoneChange;
use Carbon\Exceptions\InvalidFormatException;
use Carbon\Carbon;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use PHPUnit\Framework\TestCase;

final class CombatLogEntryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // CombatLogEntry::$previousDateFormat is static and memoizes across every parse in the
        // process, so a format learned by an earlier test would otherwise leak into this one.
        $previousDateFormatProperty = new ReflectionClass(CombatLogEntry::class)->getProperty('previousDateFormat');
        $previousDateFormatProperty->setAccessible(true);
        $previousDateFormatProperty->setValue(null, null);
    }

    /**
     * Characterization test: with the current DATE_FORMATS entries, exactly one format ever
     * matches a given regex-reachable timestamp tail (the greedy, non-backtracking `v` millisecond
     * specifier combined with Carbon's trailing-data strictness makes overlap impossible - see the
     * DATE_FORMATS doc comment). This asserts that invariant holds, so that DATE_FORMATS can safely
     * stay ordered by intended precedence without ever silently relying on last-match-wins again.
     */
    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    #[DataProvider('parseTimestamp_ShouldMatchAtMostOneDateFormat_GivenTimestampTail_DataProvider')]
    public function parseTimestamp_ShouldMatchAtMostOneDateFormat_GivenTimestampTail(string $timestamp): void
    {
        // Act
        $matchedFormats = [];
        foreach (CombatLogEntry::DATE_FORMATS as $key => $dateFormat) {
            try {
                Carbon::createFromFormat($dateFormat, $timestamp);

                $matchedFormats[] = $key;
            } catch (InvalidFormatException) {
                continue;
            }
        }

        // Assert
        Assert::assertLessThanOrEqual(
            1,
            count($matchedFormats),
            sprintf(
                'Timestamp %s matched multiple DATE_FORMATS entries (%s) - array order is now load-bearing for which one wins.',
                $timestamp,
                implode(', ', $matchedFormats),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function parseTimestamp_ShouldMatchAtMostOneDateFormat_GivenTimestampTail_DataProvider(): array
    {
        $suffixes   = ['', '-1', '-2', '-9', '-10', '-14', '0', '1', '9', '10', '14'];
        $msVariants = ['9', '94', '941'];

        $cases = [];
        foreach ($msVariants as $msVariant) {
            foreach ($suffixes as $suffix) {
                $timestamp = sprintf('5/15/2024 21:20:10.%s%s', $msVariant, $suffix);

                $cases[$timestamp] = [$timestamp];
            }
        }

        return $cases;
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    #[DataProvider('parseEvent_ShouldParseTimestamp_GivenRawLogLine_DataProvider')]
    public function parseEvent_ShouldParseTimestamp_GivenRawLogLine(
        string $rawEvent,
        int    $expectedDay,
        int    $expectedMonth,
        int    $expectedHour,
        int    $expectedMinute,
        int    $expectedSecond,
        int    $expectedMilliseconds,
    ): void {
        // Arrange
        $combatLogEntry = new CombatLogEntry($rawEvent);

        // Act
        /** @var ChallengeModeStart $parseEventResult */
        $parseEventResult = $combatLogEntry->parseEvent();

        // Assert
        self::assertNotNull($combatLogEntry->getParsedTimestamp());
        Assert::assertEquals($expectedDay, $combatLogEntry->getParsedTimestamp()->day);
        self::assertNotNull($combatLogEntry->getParsedTimestamp());
        Assert::assertEquals($expectedMonth, $combatLogEntry->getParsedTimestamp()->month);
        self::assertNotNull($combatLogEntry->getParsedTimestamp());
        Assert::assertEquals($expectedHour, $combatLogEntry->getParsedTimestamp()->hour);
        self::assertNotNull($combatLogEntry->getParsedTimestamp());
        Assert::assertEquals($expectedMinute, $combatLogEntry->getParsedTimestamp()->minute);
        self::assertNotNull($combatLogEntry->getParsedTimestamp());
        Assert::assertEquals($expectedSecond, $combatLogEntry->getParsedTimestamp()->second);
        self::assertNotNull($combatLogEntry->getParsedTimestamp());
        Assert::assertEquals($expectedMilliseconds, $combatLogEntry->getParsedTimestamp()->millisecond);
    }

    /**
     * @return array<int, mixed>
     */
    public static function parseEvent_ShouldParseTimestamp_GivenRawLogLine_DataProvider(): array
    {
        return [
            [
                '5/15 21:20:10.941  CHALLENGE_MODE_START,"The Underrot",1841,251,2,[9]',
                15,
                5,
                21,
                20,
                10,
                941,
            ], [
                '5/15 21:53:59.958  CHALLENGE_MODE_START,"Neltharus",2519,404,4,[9]',
                15,
                5,
                21,
                53,
                59,
                958,
            ],
        ];
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    public function parseEvent_givenALineWithoutATimestamp_throwsInvalidArgumentException(): void
    {
        // Arrange
        $combatLogEntry = new CombatLogEntry('ZONE_CHANGE,2526,"Algeth\'ar Academy",23');

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unable to parse event ZONE_CHANGE');

        // Act
        $combatLogEntry->parseEvent();
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    public function parseEvent_givenAnEventWithTooFewParameters_throwsWithoutWritingOutput(): void
    {
        // Arrange
        $combatLogEntry = new CombatLogEntry('6/11/2026 22:21:11.5382  SPELL_CAST_SUCCESS,Player-1-0A,"Source",0x511,0x0');

        // Act
        $exception = null;

        try {
            $combatLogEntry->parseEvent();
        } catch (InvalidArgumentException $invalidArgumentException) {
            $exception = $invalidArgumentException;
        }

        // Assert
        Assert::assertStringStartsWith('Invalid parameter count', $exception?->getMessage() ?? '');
        $this->expectOutputString('');
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    public function parseEvent_givenAKnownStrayLineWithoutATimestamp_returnsNull(): void
    {
        // Arrange
        $combatLogEntry = new CombatLogEntry("Search the gold piles for magic items!\n");

        // Act
        $result    = null;
        $exception = null;

        try {
            $result = $combatLogEntry->parseEvent();
        } catch (InvalidArgumentException $invalidArgumentException) {
            $exception = $invalidArgumentException;
        }

        // Assert
        Assert::assertNull($exception?->getMessage());
        Assert::assertNull($result);
        Assert::assertNull($combatLogEntry->getParsedEvent());
        Assert::assertNull($combatLogEntry->getParsedTimestamp());
    }

    /**
     * @param array<int, string> $eventWhiteList
     */
    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    #[DataProvider('parseEvent_givenAnEventWhiteList_onlyParsesWhiteListedEvents_DataProvider')]
    public function parseEvent_givenAnEventWhiteList_onlyParsesWhiteListedEvents(
        array   $eventWhiteList,
        ?string $expectedEventClass,
    ): void {
        // Arrange
        $combatLogEntry = new CombatLogEntry('3/25/2026 10:36:28.9051  ZONE_CHANGE,2526,"Algeth\'ar Academy",23');

        // Act
        $result = $combatLogEntry->parseEvent($eventWhiteList);

        // Assert
        Assert::assertSame($expectedEventClass, $result === null ? null : $result::class);
        Assert::assertSame($result, $combatLogEntry->getParsedEvent());
        Assert::assertEquals(25, $combatLogEntry->getParsedTimestamp()?->day);
    }

    /**
     * @return array<string, array{0: array<int, string>, 1: class-string|null}>
     */
    public static function parseEvent_givenAnEventWhiteList_onlyParsesWhiteListedEvents_DataProvider(): array
    {
        return [
            'no white list parses every event' => [[], ZoneChange::class],
            'white-listed event'               => [['CHALLENGE_MODE_START', 'ZONE_CHANGE'], ZoneChange::class],
            'event outside the white list'     => [['CHALLENGE_MODE_START', 'ENCOUNTER_START'], null],
        ];
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    public function parseEvent_givenNoCombatLogVersion_parsesWithTheLatestRetailVersion(): void
    {
        // Arrange
        $combatLogEntry = new CombatLogEntry('3/25/2026 10:36:28.9051  ZONE_CHANGE,2526,"Algeth\'ar Academy",23');

        // Act
        $result = $combatLogEntry->parseEvent();

        // Assert
        Assert::assertSame(CombatLogVersion::getLatestRetail(), $result?->getCombatLogVersion());
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    #[DataProvider('parseEvent_givenAnEarlierLine_returnsTheTimestampOfTheLineItself_DataProvider')]
    public function parseEvent_givenAnEarlierLine_returnsTheTimestampOfTheLineItself(string $earlierTimestamp, string $timestamp, string $expected): void
    {
        // Arrange
        $this->parseTimestamp($earlierTimestamp);

        // Act
        $result = $this->parseTimestamp($timestamp);

        // Assert
        Assert::assertSame($expected, $result->format('Y-m-d H:i:s.u'));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function parseEvent_givenAnEarlierLine_returnsTheTimestampOfTheLineItself_DataProvider(): array
    {
        return [
            'same second'                              => ['3/25/2026 10:36:28.9051', '3/25/2026 10:36:28.0421', '2026-03-25 10:36:28.042000'],
            'same second, no milliseconds'             => ['3/25/2026 10:36:28.9051', '3/25/2026 10:36:28.0001', '2026-03-25 10:36:28.000000'],
            'same second, one digit of milliseconds'   => ['3/25/2026 10:36:28.905-4', '3/25/2026 10:36:28.9-4', '2026-03-25 10:36:28.900000'],
            'same second, two digits of milliseconds'  => ['3/25/2026 10:36:28.905-4', '3/25/2026 10:36:28.94-4', '2026-03-25 10:36:28.940000'],
            'same second, other utc offset'            => ['3/25/2026 10:36:28.9051', '3/25/2026 10:36:28.042-10', '2026-03-25 10:36:28.042000'],
            'next second'                              => ['3/25/2026 10:36:28.9051', '3/25/2026 10:36:29.0421', '2026-03-25 10:36:29.042000'],
            'same time on another day'                 => ['3/25/2026 10:36:28.9051', '3/26/2026 10:36:28.0421', '2026-03-26 10:36:28.042000'],
            'same second, a day the month has not got' => ['2/30/2024 21:20:10.9411', '2/30/2024 21:20:10.0421', '2024-03-01 21:20:10.042000'],
        ];
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    #[DataProvider('parseEvent_givenAnInvalidTimestampAfterAValidOne_throwsInvalidArgumentException_DataProvider')]
    public function parseEvent_givenAnInvalidTimestampAfterAValidOne_throwsInvalidArgumentException(string $timestamp): void
    {
        // Arrange
        $this->parseTimestamp('3/25/2026 10:36:28.9411');

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('Unable to parse datetime: %s', $timestamp));

        // Act
        $this->parseTimestamp($timestamp);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function parseEvent_givenAnInvalidTimestampAfterAValidOne_throwsInvalidArgumentException_DataProvider(): array
    {
        return [
            'no utc offset'                                     => ['3/25/2026 10:36:28.941'],
            'utc offset out of range'                           => ['3/25/2026 10:36:28.94115'],
            'one digit of seconds, the other in the utc offset' => ['3/25/2026 10:36:2.94181'],
        ];
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    public function parseEvent_givenTheTimestampOfAnEarlierLineWasChanged_returnsTheTimestampOfTheLineItself(): void
    {
        // Arrange
        $earlierTimestamp = $this->parseTimestamp('3/25/2026 10:36:28.9051');
        $earlierTimestamp->addYear();

        // Act
        $result = $this->parseTimestamp('3/25/2026 10:36:28.0421');

        // Assert
        Assert::assertSame('2026-03-25 10:36:28.042000', $result->format('Y-m-d H:i:s.u'));
        Assert::assertSame('2027-03-25 10:36:28.905000', $earlierTimestamp->format('Y-m-d H:i:s.u'));
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    public function parseEvent_givenTheDefaultTimezoneChanged_returnsATimestampInTheNewTimezone(): void
    {
        // Arrange
        $defaultTimezone = date_default_timezone_get();

        try {
            date_default_timezone_set('UTC');
            $this->parseTimestamp('3/25/2026 10:36:28.9051');
            date_default_timezone_set('America/New_York');

            // Act
            $result = $this->parseTimestamp('3/25/2026 10:36:28.9051');
        } finally {
            date_default_timezone_set($defaultTimezone);
        }

        // Assert
        Assert::assertSame('2026-03-25 10:36:28 America/New_York', $result->format('Y-m-d H:i:s e'));
    }

    #[Test]
    #[Group('CombatLog')]
    #[Group('CombatLogEntry')]
    public function parseEvent_givenTheYearChangedSinceTheSameTimestampWithoutAYear_returnsATimestampInTheNewYear(): void
    {
        try {
            // Arrange
            Carbon::setTestNow('2025-07-01 00:00:00');
            $this->parseTimestamp('3/25 10:36:28.905');
            Carbon::setTestNow('2026-07-01 00:00:00');

            // Act
            $result = $this->parseTimestamp('3/25 10:36:28.905');
        } finally {
            Carbon::setTestNow();
        }

        // Assert
        Assert::assertSame('2026-03-25 10:36:28.905000', $result->format('Y-m-d H:i:s.u'));
    }

    private function parseTimestamp(string $timestamp): Carbon
    {
        $combatLogEntry = new CombatLogEntry(sprintf('%s  ZONE_CHANGE,2526,"Algeth\'ar Academy",23', $timestamp));
        $combatLogEntry->parseEvent();

        return $combatLogEntry->getParsedTimestamp() ?? throw new LogicException('The line has no timestamp');
    }
}
