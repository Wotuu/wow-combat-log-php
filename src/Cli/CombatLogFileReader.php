<?php

namespace Wotuu\WowCombatLog\Cli;

use FilesystemIterator;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;
use Wotuu\WowCombatLog\BaseEvent;
use Wotuu\WowCombatLog\CombatLogEntry;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\SpecialEvents\Interfaces\HasCombatLogVersionInterface;

/**
 * Reads combat log files line by line and parses every line the way a consumer of the package does.
 */
final class CombatLogFileReader
{
    /**
     * Files are kept in the given order; a directory contributes every regular file below it, sorted by
     * path in byte order.
     *
     * @param  list<string> $paths
     * @return list<string>
     */
    public static function expandPaths(array $paths): array
    {
        $files = [];
        foreach ($paths as $path) {
            if (is_file($path)) {
                $files[] = $path;
            } elseif (is_dir($path)) {
                $directoryFiles = [];
                /** @var SplFileInfo $fileInfo */
                foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $fileInfo) {
                    if ($fileInfo->isFile()) {
                        $directoryFiles[] = $fileInfo->getPathname();
                    }
                }

                usort($directoryFiles, strcmp(...));
                array_push($files, ...$directoryFiles);
            } else {
                throw new InvalidArgumentException(sprintf('No such file or directory: %s', $path));
            }
        }

        return $files;
    }

    /**
     * Parses every line of the file in order. The combat log version starts at the latest Retail build for every
     * file and follows each COMBAT_LOG_VERSION line from there on. The line terminator ("\n" or "\r\n") is
     * stripped before parsing.
     *
     * @param callable(string, ?BaseEvent, ?Throwable): void $onLine Receives the line and either its event
     *                                                               (null when ignored) or what it threw
     */
    public function parseFile(string $filePath, callable $onLine): void
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException(sprintf('Unable to open %s', $filePath));
        }

        $combatLogVersion = CombatLogVersion::getLatestRetail();

        // CombatLogEntry::parseEvent() echoes the failing line before rethrowing; keep that off stdout.
        ob_start(static fn (string $buffer): string => '', 65536);

        try {
            while (($line = fgets($handle)) !== false) {
                if (str_ends_with($line, "\n")) {
                    $line = substr($line, 0, -1);
                }

                if (str_ends_with($line, "\r")) {
                    $line = substr($line, 0, -1);
                }

                $event = null;
                $error = null;
                try {
                    $event = new CombatLogEntry($line)->parseEvent([], $combatLogVersion);
                } catch (Throwable $throwable) {
                    $error = $throwable;
                }

                if ($event instanceof HasCombatLogVersionInterface) {
                    $combatLogVersion = $event->getVersionLong();
                }

                $onLine($line, $event, $error);
            }
        } finally {
            ob_end_clean();
            fclose($handle);
        }
    }
}
