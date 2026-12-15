<?php

namespace Wotuu\WowCombatLog\Cli;

use InvalidArgumentException;
use Throwable;
use Wotuu\WowCombatLog\BaseEvent;

/**
 * The `wow-combat-log` command line tool: `dump` writes every parsed line as NDJSON, `bench` times the parser.
 */
final class Application
{
    public const int EXIT_OK = 0;

    public const int EXIT_OUTPUT_FAILED = 1;

    public const int EXIT_USAGE = 2;

    private const int OUTPUT_BUFFER_BYTES = 65536;

    private const string USAGE = <<<'TXT'
Usage:
  wow-combat-log dump <file|directory>...
  wow-combat-log bench [--runs=N] <file|directory>...

dump   Parses every line and writes one JSON object per line to stdout (format: docs/dump-format.md),
       plus one JSON summary line per file and a total to stderr.
bench  Parses every line without output and reports timings as JSON on stdout.

TXT;

    /**
     * @param resource $stdout
     * @param resource $stderr
     */
    public function __construct(
        private $stdout,
        private $stderr,
    ) {
    }

    /**
     * @param list<string> $arguments The command line arguments without the script name
     */
    public function run(array $arguments): int
    {
        $command = array_shift($arguments);

        try {
            return match ($command) {
                'dump'  => $this->dump($this->parseOptions($arguments, [])[1]),
                'bench' => $this->bench(...$this->parseBenchArguments($arguments)),
                'help', '--help', '-h' => $this->usage(self::EXIT_OK),
                default => $this->usage(self::EXIT_USAGE),
            };
        } catch (OutputWriteException $exception) {
            fwrite($this->stderr, sprintf("%s\n", $exception->getMessage()));

            return self::EXIT_OUTPUT_FAILED;
        } catch (InvalidArgumentException $exception) {
            fwrite($this->stderr, sprintf("%s\n\n", $exception->getMessage()));

            return $this->usage(self::EXIT_USAGE);
        }
    }

    /**
     * @param list<string> $paths
     */
    private function dump(array $paths): int
    {
        $files  = CombatLogFileReader::expandPaths($paths);
        $reader = new CombatLogFileReader();
        $dumper = new EventDumper();
        $totals = ['files' => count($files), 'lines' => 0, 'events' => 0, 'nulls' => 0, 'errors' => 0];

        foreach ($files as $file) {
            $counts = ['lines' => 0, 'events' => 0, 'nulls' => 0, 'errors' => 0];
            $buffer = '';

            $reader->parseFile($file, function (string $line, ?BaseEvent $event, ?Throwable $error) use ($dumper, &$counts, &$buffer): void {
                $counts['lines']++;
                if ($error !== null) {
                    $counts['errors']++;
                    $buffer .= $dumper->dumpError($error) . "\n";
                } else {
                    $counts[$event === null ? 'nulls' : 'events']++;
                    $buffer .= $dumper->dumpEvent($event) . "\n";
                }

                if (strlen($buffer) >= self::OUTPUT_BUFFER_BYTES) {
                    $this->writeAll($this->stdout, $buffer);
                    $buffer = '';
                }
            });

            $this->writeAll($this->stdout, $buffer);
            fwrite($this->stderr, $this->encodeReport(['file' => $file] + $counts) . "\n");

            foreach ($counts as $key => $count) {
                $totals[$key] += $count;
            }
        }

        fwrite($this->stderr, $this->encodeReport(['total' => $totals]) . "\n");

        return self::EXIT_OK;
    }

    /**
     * @param list<string> $paths
     */
    private function bench(int $runs, array $paths): int
    {
        $files  = CombatLogFileReader::expandPaths($paths);
        $reader = new CombatLogFileReader();

        $runResults = [];
        $counts     = ['lines' => 0, 'events' => 0, 'nulls' => 0, 'errors' => 0];
        for ($run = 0; $run < $runs; $run++) {
            $counts  = ['lines' => 0, 'events' => 0, 'nulls' => 0, 'errors' => 0];
            $onLine  = static function (string $line, ?BaseEvent $event, ?Throwable $error) use (&$counts): void {
                $counts['lines']++;
                $counts[$error !== null ? 'errors' : ($event === null ? 'nulls' : 'events')]++;
            };
            $started = hrtime(true);
            foreach ($files as $file) {
                $reader->parseFile($file, $onLine);
            }

            $wallSeconds  = (hrtime(true) - $started) / 1e9;
            $runResults[] = [
                'wall_seconds'     => round($wallSeconds, 6),
                'lines_per_second' => $wallSeconds > 0 ? round($counts['lines'] / $wallSeconds, 1) : null,
            ];
        }

        $linesPerSecond       = array_values(array_filter(array_column($runResults, 'lines_per_second'), static fn (?float $value): bool => $value !== null));
        $medianLinesPerSecond = $this->median($linesPerSecond);
        $spread               = ['min_lines_per_second' => null, 'max_lines_per_second' => null, 'max_minus_min_over_median' => null];
        if ($linesPerSecond !== []) {
            $spread = [
                'min_lines_per_second'      => min($linesPerSecond),
                'max_lines_per_second'      => max($linesPerSecond),
                'max_minus_min_over_median' => $medianLinesPerSecond > 0 ? round((max($linesPerSecond) - min($linesPerSecond)) / $medianLinesPerSecond, 4) : null,
            ];
        }

        $this->writeAll($this->stdout, $this->encodeReport([
            'timed_region'            => 'Per run: opening and reading every file line by line, and CombatLogEntry::parseEvent() on every line. File reading is inside the timed region; no output is produced.',
            'files'                   => count($files),
            'lines'                   => $counts['lines'],
            'events'                  => $counts['events'],
            'nulls'                   => $counts['nulls'],
            'errors'                  => $counts['errors'],
            'runs'                    => $runResults,
            'median_wall_seconds'     => $this->median(array_column($runResults, 'wall_seconds')),
            'median_lines_per_second' => $medianLinesPerSecond,
            'spread'                  => $spread,
            'peak_memory_bytes'       => memory_get_peak_usage(true),
            'php_version'             => PHP_VERSION,
            'opcache'                 => $this->opcacheSettings(),
        ], JSON_PRETTY_PRINT) . "\n");

        return self::EXIT_OK;
    }

    /**
     * @param  list<string>       $arguments
     * @return array{int, list<string>}
     */
    private function parseBenchArguments(array $arguments): array
    {
        [$options, $paths] = $this->parseOptions($arguments, ['runs']);

        $runs = $options['runs'] ?? '1';
        if (!ctype_digit($runs) || (int)$runs < 1) {
            throw new InvalidArgumentException(sprintf('--runs must be a positive integer, got "%s"', $runs));
        }

        return [(int)$runs, $paths];
    }

    /**
     * @param  list<string>                                $arguments
     * @param  list<string>                                $allowedOptions
     * @return array{array<string, string>, list<string>}
     */
    private function parseOptions(array $arguments, array $allowedOptions): array
    {
        $options = [];
        $paths   = [];
        foreach ($arguments as $argument) {
            if (!str_starts_with($argument, '--')) {
                $paths[] = $argument;

                continue;
            }

            [$name, $value] = array_pad(explode('=', substr($argument, 2), 2), 2, '');
            if (!in_array($name, $allowedOptions, true)) {
                throw new InvalidArgumentException(sprintf('Unknown option %s', $argument));
            }

            $options[$name] = $value;
        }

        if ($paths === []) {
            throw new InvalidArgumentException('No files or directories given');
        }

        return [$options, $paths];
    }

    /**
     * @return array<string, mixed>
     */
    private function opcacheSettings(): array
    {
        $loaded = extension_loaded('Zend OPcache');
        $status = $loaded && function_exists('opcache_get_status') ? opcache_get_status(false) : false;

        return [
            'loaded'          => $loaded,
            'enable_cli'      => $loaded ? ini_get('opcache.enable_cli') : null,
            'jit'             => $loaded ? ini_get('opcache.jit') : null,
            'jit_buffer_size' => $loaded ? ini_get('opcache.jit_buffer_size') : null,
            'jit_enabled'     => is_array($status) ? ($status['jit']['enabled'] ?? false) : false,
            'jit_on'          => is_array($status) ? ($status['jit']['on'] ?? false) : false,
        ];
    }

    /**
     * @param list<float|int> $values
     */
    private function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $middle = intdiv(count($values), 2);

        $median = count($values) % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;

        return round((float)$median, 6);
    }

    /**
     * @param array<string, mixed> $report
     */
    private function encodeReport(array $report, int $flags = 0): string
    {
        return json_encode($report, $flags | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    /**
     * fwrite() may write only part of the data (a pipe or a nearly full disk) or nothing at all.
     *
     * @param  resource             $stream
     * @throws OutputWriteException
     */
    private function writeAll($stream, string $data): void
    {
        $length = strlen($data);
        for ($offset = 0; $offset < $length; $offset += $written) {
            $written = fwrite($stream, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new OutputWriteException(sprintf('Unable to write to the output: %d of %d bytes written', $offset, $length));
            }
        }
    }

    private function usage(int $exitCode): int
    {
        fwrite($exitCode === self::EXIT_OK ? $this->stdout : $this->stderr, self::USAGE);

        return $exitCode;
    }
}
