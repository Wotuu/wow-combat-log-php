<?php

namespace Wotuu\WowCombatLog;

use Wotuu\WowCombatLog\CombatEvents\AdvancedCombatLogEvent;
use Wotuu\WowCombatLog\CombatEvents\CombatLogEvent;
use Wotuu\WowCombatLog\SpecialEvents\SpecialEvent;
use Carbon\Exceptions\InvalidFormatException;
use Error;
use Exception;
use Carbon\Carbon;
use InvalidArgumentException;

class CombatLogEntry
{
    /**
     * Tried in order in {@see parseTimestampByDateFormat()}; the first match wins and is memoized. Order is
     * load-bearing only if a future entry overlaps with an earlier one - today none do.
     */
    public const DATE_FORMATS = [
        'm/d H:i:s.v',
        'm/d/Y H:i:s.v-1',
        // These are all the timezones that are used in the combat log
        'm/d/Y H:i:s.v-2',
        'm/d/Y H:i:s.v-3',
        'm/d/Y H:i:s.v-4',
        'm/d/Y H:i:s.v-5',
        'm/d/Y H:i:s.v-6',
        'm/d/Y H:i:s.v-7',
        'm/d/Y H:i:s.v-8',
        'm/d/Y H:i:s.v-9',
        'm/d/Y H:i:s.v-10',
        'm/d/Y H:i:s.v-11',
        'm/d/Y H:i:s.v-12',
        'm/d/Y H:i:s.v-13',
        'm/d/Y H:i:s.v-14',
        'm/d/Y H:i:s.v0',
        'm/d/Y H:i:s.v1',
        'm/d/Y H:i:s.v2',
        'm/d/Y H:i:s.v3',
        'm/d/Y H:i:s.v4',
        'm/d/Y H:i:s.v5',
        'm/d/Y H:i:s.v6',
        'm/d/Y H:i:s.v7',
        'm/d/Y H:i:s.v8',
        'm/d/Y H:i:s.v9',
        'm/d/Y H:i:s.v10',
        'm/d/Y H:i:s.v11',
        'm/d/Y H:i:s.v12',
        'm/d/Y H:i:s.v13',
        'm/d/Y H:i:s.v14',
    ];

    private const array RAW_EVENT_IGNORE = [
        'Search the gold piles for magic items!',
        'Everyone within 10 yards will be consumed!',
        ':20|t Voidstone Monstrosity is weakened by |cFFFF0000|Hspell:423839|h[Storm\'s Vengeance]|h|r!',
        // This is sometimes randomly put in the combat log. If this is not a bug and something that keeps returning
        // we may need to find a better solution
        'COMBAT_LOG_VERSION,20,ADVANCED_LOG_ENABLED,1,BUILD_VERSION,11.0.0,PROJECT_ID,1',
    ];

    /** The date and time up to the second, three digits of milliseconds, and the UTC offset that follows them. */
    private const string DATED_TIMESTAMP_PATTERN = '/^(\d+\/\d+\/\d+ \d+:\d+:\d+)\.(\d{3})(-?\d+)$/D';

    /** @var int|null Remembers what date format was last found in the combat log and uses that for subsequent format parses first. */
    private static ?int $previousDateFormat = null;

    /** @var Carbon|null The last dated timestamp; about a hundred lines in a row differ from it only in their milliseconds. */
    private static ?Carbon $previousTimestamp = null;

    /** @var string|null Everything {@see $previousTimestamp} depends on, except its milliseconds. */
    private static ?string $previousTimestampKey = null;

    private ?Carbon $parsedTimestamp = null;

    private ?BaseEvent $parsedEvent = null;

    public function __construct(private readonly string $rawEvent)
    {
    }

    /**
     * @param array<int, string> $eventWhiteList   Empty to return all events
     * @param int|null           $combatLogVersion Null for the latest registered Retail version
     *
     * @throws Exception
     */
    public function parseEvent(
        array $eventWhiteList = [],
        ?int  $combatLogVersion = null,
    ): ?BaseEvent {
        $combatLogVersion ??= CombatLogVersion::getLatestRetail();

        $matches = [];
        if (!preg_match('/(\d*\/\d*(?:\/\d*)? \d*:\d*:\d*.\d*(?:-\d*)?)\s\s(.+)/', $this->rawEvent, $matches)) {
            if (!in_array(trim($this->rawEvent), self::RAW_EVENT_IGNORE)) {
                throw new InvalidArgumentException(sprintf('Unable to parse event %s', $this->rawEvent));
            }

            return null;
        }

        try {
            $this->parsedTimestamp = $this->parseTimestamp($matches[1]);
        } catch (InvalidFormatException $invalidFormatException) {
            throw new Exception(sprintf('Unable to parse datetime: %s', $matches[1]), $invalidFormatException->getCode(), $invalidFormatException);
        }

        $eventData     = $matches[2];
        $mayParseEvent = empty($eventWhiteList);

        if (!$mayParseEvent) {
            foreach ($eventWhiteList as $whiteListedName) {
                if ($mayParseEvent = $whiteListedName !== '' && str_starts_with($eventData, $whiteListedName)) {
                    break;
                }
            }
        }

        if ($mayParseEvent) {
            $parameters = CombatLogStringParser::parseCombatLogLine($eventData);

            $eventName = array_shift($parameters) ?? '';

            try {
                if (in_array($eventName, SpecialEvent::SPECIAL_EVENT_ALL)) {
                    $this->parsedEvent = SpecialEvent::createFromEventName($combatLogVersion, $this->parsedTimestamp, $eventName, $parameters, $this->rawEvent);
                }
                // https://wowpedia.fandom.com/wiki/COMBAT_LOG_EVENT
                // 11 base, 3 prefix, 9 suffix = 23 max parameters for non-advanced
                elseif (count($parameters) > 23) {
                    $this->parsedEvent = new AdvancedCombatLogEvent($combatLogVersion, $this->parsedTimestamp, $eventName, $this->rawEvent)->setParameters($parameters);
                } else {
                    $this->parsedEvent = new CombatLogEvent($combatLogVersion, $this->parsedTimestamp, $eventName, $this->rawEvent)->setParameters($parameters);
                }
            } catch (Error|Exception $exception) {
                echo sprintf('%s parsing: %s', PHP_EOL . PHP_EOL . $exception->getMessage(), $this->rawEvent);

                throw $exception;
            }
        }

        return $this->parsedEvent;
    }

    public function getRawEvent(): string
    {
        return $this->rawEvent;
    }

    /**
     * @return Carbon|null Can be null if accessed before event was parsed, or if event was part of RAW_EVENT_IGNORE
     *                     and it didn't have any timestamp as a result.
     */
    public function getParsedTimestamp(): ?Carbon
    {
        return $this->parsedTimestamp;
    }

    public function getParsedEvent(): ?BaseEvent
    {
        return $this->parsedEvent;
    }

    private function parseTimestamp(string $timestamp): Carbon
    {
        // Without a year the result depends on the current one
        if (!preg_match(self::DATED_TIMESTAMP_PATTERN, $timestamp, $matches)) {
            return $this->parseTimestampByDateFormat($timestamp);
        }

        [, $second, $milliseconds, $utcOffset] = $matches;

        $key = sprintf('%s|%s|%s', $second, $utcOffset, date_default_timezone_get());
        if (self::$previousTimestamp === null || self::$previousTimestampKey !== $key) {
            self::$previousTimestamp    = $this->parseTimestampByDateFormat($timestamp);
            self::$previousTimestampKey = $key;
        }

        return (clone self::$previousTimestamp)->setMicrosecond((int)$milliseconds * 1000);
    }

    private function parseTimestampByDateFormat(string $timestamp): Carbon
    {
        $parsedTimestamp = null;

        // If we had a previous date format, try to parse with that format first
        if (self::$previousDateFormat !== null) {
            try {
                $parsedTimestamp = Carbon::createFromFormat(self::DATE_FORMATS[self::$previousDateFormat], $timestamp);
                if ($parsedTimestamp !== null) {
                    return $parsedTimestamp;
                }
            } catch (InvalidFormatException) {
                // Ignore, we'll try the other formats
            }
        }

        foreach (self::DATE_FORMATS as $key => $dateFormat) {
            // Don't double-check if it's not needed
            if ($key === self::$previousDateFormat) {
                continue;
            }

            try {
                $parsedTimestamp = Carbon::createFromFormat($dateFormat, $timestamp);

                self::$previousDateFormat = $key;

                break;
            } catch (InvalidFormatException) {
                continue;
            }
        }

        if ($parsedTimestamp === null) {
            throw new InvalidArgumentException(sprintf('Unable to parse datetime: %s', $timestamp));
        }

        return $parsedTimestamp;
    }
}
