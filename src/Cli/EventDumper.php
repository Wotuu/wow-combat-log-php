<?php

namespace Wotuu\WowCombatLog\Cli;

use BackedEnum;
use DateTimeInterface;
use ReflectionClass;
use ReflectionMethod;
use Throwable;
use UnitEnum;
use Wotuu\WowCombatLog\BaseEvent;

/**
 * Renders a parsed event as one deterministic JSON object, in the format docs/dump-format.md describes.
 */
final class EventDumper
{
    private const int JSON_STRING_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_LINE_TERMINATORS | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    /** Must stay identical to the timestamp pattern in {@see \Wotuu\WowCombatLog\CombatLogEntry::parseEvent()}. */
    private const string TIMESTAMP_PATTERN = '/(\d*\/\d*(?:\/\d*)? \d*:\d*:\d*.\d*(?:-\d*)?)\s\s(.+)/';

    /** @var array<class-string, list<string>> */
    private array $getterNamesByClass = [];

    public function __construct()
    {
        // json_encode() renders floats with this precision; -1 is the shortest round-trip representation.
        ini_set('serialize_precision', '-1');
    }

    public function dumpEvent(?BaseEvent $event): string
    {
        if ($event === null) {
            return '{"event":null}';
        }

        return $this->encodeObject($event, 'event', $this->extractRawTimestamp($event->getRawEvent()));
    }

    public function dumpError(Throwable $throwable): string
    {
        return sprintf('{"error":%s}', $this->encodeString($this->shortClassName($throwable::class)));
    }

    public function encodeValue(mixed $value, ?string $rawTimestamp = null): string
    {
        return match (true) {
            $value === null                     => 'null',
            is_bool($value)                     => $value ? 'true' : 'false',
            is_int($value)                      => (string)$value,
            is_float($value)                    => $this->encodeFloat($value),
            is_string($value)                   => $this->encodeString($value),
            is_array($value)                    => $this->encodeArray($value),
            $value instanceof DateTimeInterface => $this->encodeTimestamp($value, $rawTimestamp),
            $value instanceof BackedEnum        => $this->encodeValue($value->value),
            $value instanceof UnitEnum          => $this->encodeString($value->name),
            is_object($value)                   => $this->encodeObject($value, 'class', null),
            default                             => $this->encodeString(get_debug_type($value)),
        };
    }

    /**
     * Shortest round-trip digits, never in exponent notation and without a trailing ".0" - what Rust's
     * `Display` for f64 prints.
     */
    public function encodeFloat(float $value): string
    {
        if (is_nan($value)) {
            return '"NaN"';
        }

        if (is_infinite($value)) {
            return $value > 0 ? '"inf"' : '"-inf"';
        }

        if ($value === 0.0) {
            return fdiv(1, $value) < 0 ? '-0' : '0';
        }

        $shortest = json_encode($value, JSON_THROW_ON_ERROR);
        if (!preg_match('/^(-?)(\d+)(?:\.(\d+))?(?:[eE]([+-]?\d+))?$/', $shortest, $matches)) {
            return $shortest;
        }

        $sign          = $matches[1];
        $digits        = $matches[2] . ($matches[3] ?? '');
        $pointPosition = strlen($matches[2]) + (int)($matches[4] ?? 0);

        $trimmedDigits  = ltrim($digits, '0');
        $pointPosition -= strlen($digits) - strlen($trimmedDigits);
        $digits         = rtrim($trimmedDigits, '0');
        $length         = strlen($digits);

        if ($pointPosition <= 0) {
            $plain = sprintf('0.%s%s', str_repeat('0', -$pointPosition), $digits);
        } elseif ($pointPosition >= $length) {
            $plain = sprintf('%s%s', $digits, str_repeat('0', $pointPosition - $length));
        } else {
            $plain = sprintf('%s.%s', substr($digits, 0, $pointPosition), substr($digits, $pointPosition));
        }

        return $sign . $plain;
    }

    private function encodeString(string $value): string
    {
        return json_encode($value, self::JSON_STRING_FLAGS);
    }

    /**
     * @param array<array-key, mixed> $value
     */
    private function encodeArray(array $value): string
    {
        $parts = [];
        if (array_is_list($value)) {
            foreach ($value as $item) {
                $parts[] = $this->encodeValue($item);
            }

            return sprintf('[%s]', implode(',', $parts));
        }

        foreach ($value as $key => $item) {
            $parts[] = sprintf('%s:%s', $this->encodeString((string)$key), $this->encodeValue($item));
        }

        return sprintf('{%s}', implode(',', $parts));
    }

    private function encodeTimestamp(DateTimeInterface $timestamp, ?string $rawTimestamp): string
    {
        // A timestamp without a year gets the current year from the date parser, so it has no stable rendering.
        $hasYear = $rawTimestamp === null || substr_count(explode(' ', $rawTimestamp)[0], '/') === 2;

        return sprintf(
            '{"raw":%s,"iso":%s}',
            $rawTimestamp === null ? 'null' : $this->encodeString($rawTimestamp),
            $hasYear ? $this->encodeString($timestamp->format('Y-m-d\TH:i:s.v')) : 'null',
        );
    }

    private function encodeObject(object $object, string $classKey, ?string $rawTimestamp): string
    {
        $parts = [sprintf('"%s":%s', $classKey, $this->encodeString($this->shortClassName($object::class)))];

        foreach ($this->getGetterNames($object::class) as $getterName) {
            try {
                $encoded = $this->encodeValue($object->$getterName(), $rawTimestamp);
            } catch (Throwable $throwable) {
                $encoded = $this->dumpError($throwable);
            }

            $parts[] = sprintf('%s:%s', $this->encodeString($getterName), $encoded);
        }

        return sprintf('{%s}', implode(',', $parts));
    }

    /**
     * Public, non-static get/is/has methods without required parameters, ordered by where each name is first
     * declared: the root ancestor's methods first, each class's methods in source order.
     *
     * @param  class-string $className
     * @return list<string>
     */
    private function getGetterNames(string $className): array
    {
        if (isset($this->getterNamesByClass[$className])) {
            return $this->getterNamesByClass[$className];
        }

        $hierarchy = [];
        for ($reflection = new ReflectionClass($className); $reflection !== false; $reflection = $reflection->getParentClass()) {
            array_unshift($hierarchy, $reflection);
        }

        $getterNames = [];
        foreach ($hierarchy as $reflection) {
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $reflection->getName() ||
                    $method->isStatic() ||
                    $method->getNumberOfRequiredParameters() > 0 ||
                    !preg_match('/^(get|is|has)[A-Z0-9_]/', $method->getName())) {
                    continue;
                }

                $getterNames[strtolower($method->getName())] ??= $method->getName();
            }
        }

        return $this->getterNamesByClass[$className] = array_values($getterNames);
    }

    private function extractRawTimestamp(string $rawEvent): ?string
    {
        return preg_match(self::TIMESTAMP_PATTERN, $rawEvent, $matches) ? $matches[1] : null;
    }

    private function shortClassName(string $className): string
    {
        $separatorPosition = strrpos($className, '\\');

        return $separatorPosition === false ? $className : substr($className, $separatorPosition + 1);
    }
}
