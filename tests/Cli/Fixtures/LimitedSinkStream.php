<?php

namespace Wotuu\WowCombatLog\Tests\Cli\Fixtures;

/**
 * A `limited-sink://` stream that accepts at most {@see $maxBytesPerWrite} bytes per write, refuses every
 * second write when {@see $refuseEverySecondWrite} is set (a busy non-blocking pipe), and refuses every write
 * once {@see $capacity} bytes have been taken (a full disk). PHP retries short writes itself and only hands a
 * partial count back to fwrite() after a refused write.
 */
final class LimitedSinkStream
{
    public const string PROTOCOL = 'limited-sink';

    public static string $contents = '';

    public static int $maxBytesPerWrite = PHP_INT_MAX;

    public static int $capacity = PHP_INT_MAX;

    public static bool $refuseEverySecondWrite = false;

    private static int $writeCalls = 0;

    /** @var resource|null Set by PHP for every stream wrapper instance */
    public $context;

    public static function register(int $maxBytesPerWrite, int $capacity, bool $refuseEverySecondWrite = false): void
    {
        self::$contents               = '';
        self::$maxBytesPerWrite       = $maxBytesPerWrite;
        self::$capacity               = $capacity;
        self::$refuseEverySecondWrite = $refuseEverySecondWrite;
        self::$writeCalls             = 0;

        if (!in_array(self::PROTOCOL, stream_get_wrappers(), true)) {
            stream_wrapper_register(self::PROTOCOL, self::class);
        }
    }

    public static function unregister(): void
    {
        if (in_array(self::PROTOCOL, stream_get_wrappers(), true)) {
            stream_wrapper_unregister(self::PROTOCOL);
        }
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        if (self::$refuseEverySecondWrite && ++self::$writeCalls % 2 === 0) {
            return 0;
        }

        $accepted = substr($data, 0, min(self::$maxBytesPerWrite, max(0, self::$capacity - strlen(self::$contents))));
        self::$contents .= $accepted;

        return strlen($accepted);
    }

    public function stream_flush(): bool
    {
        return true;
    }

    public function stream_close(): void
    {
    }
}
