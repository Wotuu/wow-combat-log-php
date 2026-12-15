<?php

namespace Wotuu\WowCombatLog\Tests\Cli;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Wotuu\WowCombatLog\Cli\Application;
use Wotuu\WowCombatLog\Cli\CombatLogFileReader;
use Wotuu\WowCombatLog\CombatLogVersion;
use Wotuu\WowCombatLog\Tests\Cli\Fixtures\LimitedSinkStream;

final class ApplicationTest extends TestCase
{
    private const string COMBAT_LOG_VERSION_10_1_0 = '5/15/2024 21:20:10.9410  COMBAT_LOG_VERSION,20,ADVANCED_LOG_ENABLED,1,BUILD_VERSION,10.1.0,PROJECT_ID,1';

    private const string UNIT_DIED_EVENT = '5/15/2024 21:20:13.0450  UNIT_DIED,0000000000000000,nil,0x80000000,0x80000000,Creature-0-4242-1754-18905-36830-000045142C,"Wrathbone Laborer",0xa48,0x0,0';

    private const string IGNORED_EVENT = 'Search the gold piles for magic items!';

    private const string UNPARSABLE_LINE = 'not a combat log line';

    private const string UNIT_DIED_MISSING_PARAMETERS = '5/15/2024 21:20:13.0450  UNIT_DIED,0000000000000000,nil';

    private string $directory;

    /** @var resource */
    private $stdout;

    /** @var resource */
    private $stderr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sprintf('%s/wow-combat-log-cli-%s', sys_get_temp_dir(), bin2hex(random_bytes(6)));
        mkdir($this->directory);

        $this->stdout = $this->openMemoryStream();
        $this->stderr = $this->openMemoryStream();
    }

    protected function tearDown(): void
    {
        /** @var SplFileInfo $fileInfo */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->directory, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $fileInfo) {
            $fileInfo->isDir() ? rmdir($fileInfo->getPathname()) : unlink($fileInfo->getPathname());
        }

        rmdir($this->directory);

        parent::tearDown();
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenDumpOfFileWithVersionLine_parsesFollowingLinesWithThatVersion(): void
    {
        // Arrange
        $file = $this->writeFile('a.txt', [self::COMBAT_LOG_VERSION_10_1_0, self::UNIT_DIED_EVENT]);

        // Act
        $exitCode = $this->runApplication(['dump', $file]);

        // Assert
        $lines = $this->decodedStdoutLines();
        Assert::assertSame(Application::EXIT_OK, $exitCode);
        Assert::assertSame(CombatLogVersion::getLatestRetail(), $lines[0]['getCombatLogVersion']);
        Assert::assertSame(CombatLogVersion::RETAIL_10_1_0, $lines[1]['getCombatLogVersion']);
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenDumpOfTwoFiles_startsEveryFileAtTheLatestRetailVersion(): void
    {
        // Arrange
        $first  = $this->writeFile('a.txt', [self::COMBAT_LOG_VERSION_10_1_0]);
        $second = $this->writeFile('b.txt', [self::UNIT_DIED_EVENT]);

        // Act
        $this->runApplication(['dump', $first, $second]);

        // Assert
        $lines = $this->decodedStdoutLines();
        Assert::assertSame('UnitDied', $lines[1]['event']);
        Assert::assertSame(CombatLogVersion::getLatestRetail(), $lines[1]['getCombatLogVersion']);
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenDumpOfFailingAndIgnoredLines_writesErrorAndNullAndContinues(): void
    {
        // Arrange
        $file = $this->writeFile('a.txt', [self::UNPARSABLE_LINE, self::IGNORED_EVENT, self::UNIT_DIED_EVENT]);

        // Act
        $this->runApplication(['dump', $file]);

        // Assert
        $lines = explode("\n", rtrim($this->streamContents($this->stdout), "\n"));
        Assert::assertCount(3, $lines);
        Assert::assertSame('{"error":"InvalidArgumentException"}', $lines[0]);
        Assert::assertSame('{"event":null}', $lines[1]);
        Assert::assertStringStartsWith('{"event":"UnitDied",', $lines[2]);
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenDumpOfLineThatFailsInsideTheParser_printsNothingButTheErrorObject(): void
    {
        // Arrange
        $file = $this->writeFile('a.txt', [self::UNIT_DIED_MISSING_PARAMETERS]);
        $this->expectOutputString('');

        // Act
        $this->runApplication(['dump', $file]);

        // Assert
        Assert::assertStringStartsWith('{"error":', $this->streamContents($this->stdout));
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenDumpOfFileWithCrlfLineEndings_parsesLinesWithoutTheCarriageReturn(): void
    {
        // Arrange
        $file = sprintf('%s/crlf.txt', $this->directory);
        file_put_contents($file, sprintf("%s\r\n%s\r\n", self::UNIT_DIED_EVENT, self::UNIT_DIED_EVENT));

        // Act
        $this->runApplication(['dump', $file]);

        // Assert
        $lines = $this->decodedStdoutLines();
        Assert::assertCount(2, $lines);
        Assert::assertSame(self::UNIT_DIED_EVENT, $lines[0]['getRawEvent']);
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenDump_writesCountsPerFileAndTotalToStderr(): void
    {
        // Arrange
        $file = $this->writeFile('a.txt', [self::UNPARSABLE_LINE, self::IGNORED_EVENT, self::UNIT_DIED_EVENT, self::UNIT_DIED_EVENT]);

        // Act
        $this->runApplication(['dump', $file]);

        // Assert
        $reports = array_map(
            static fn (string $line): mixed => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            explode("\n", rtrim($this->streamContents($this->stderr), "\n")),
        );
        Assert::assertSame([
            ['file' => $file, 'lines' => 4, 'events' => 2, 'nulls' => 1, 'errors' => 1],
            ['total' => ['files' => 1, 'lines' => 4, 'events' => 2, 'nulls' => 1, 'errors' => 1]],
        ], $reports);
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenDumpToStdoutWithPartialWrites_writesTheWholeDump(): void
    {
        // Arrange
        $file = $this->writeFile('a.txt', [self::UNPARSABLE_LINE, self::IGNORED_EVENT, self::UNPARSABLE_LINE]);
        LimitedSinkStream::register(5, PHP_INT_MAX, true);
        $sink = fopen(sprintf('%s://stdout', LimitedSinkStream::PROTOCOL), 'wb');
        Assert::assertNotFalse($sink);

        try {
            // Act
            $exitCode = new Application($sink, $this->stderr)->run(['dump', $file]);

            // Assert
            Assert::assertSame(Application::EXIT_OK, $exitCode);
            Assert::assertSame("{\"error\":\"InvalidArgumentException\"}\n{\"event\":null}\n{\"error\":\"InvalidArgumentException\"}\n", LimitedSinkStream::$contents);
        } finally {
            fclose($sink);
            LimitedSinkStream::unregister();
        }
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenDumpToStdoutThatRunsOutOfSpace_returnsOutputFailedExitCode(): void
    {
        // Arrange
        $file = $this->writeFile('a.txt', [self::UNPARSABLE_LINE, self::IGNORED_EVENT, self::UNPARSABLE_LINE]);
        LimitedSinkStream::register(PHP_INT_MAX, 20);
        $sink = fopen(sprintf('%s://stdout', LimitedSinkStream::PROTOCOL), 'wb');
        Assert::assertNotFalse($sink);

        try {
            // Act
            $exitCode = new Application($sink, $this->stderr)->run(['dump', $file]);

            // Assert
            Assert::assertSame(Application::EXIT_OUTPUT_FAILED, $exitCode);
            Assert::assertStringContainsString('Unable to write to the output', $this->streamContents($this->stderr));
        } finally {
            fclose($sink);
            LimitedSinkStream::unregister();
        }
    }

    #[Test]
    #[Group('Cli')]
    public function expandPaths_givenDirectory_returnsFilesBelowItInPathOrder(): void
    {
        // Arrange
        foreach (['m.txt', 'z.txt', 'b.txt', 'sub/c.txt', 'a.txt', 'k.txt'] as $relativePath) {
            $this->writeFile($relativePath, [self::UNIT_DIED_EVENT]);
        }

        // Act
        $result = CombatLogFileReader::expandPaths([$this->directory]);

        // Assert
        Assert::assertSame(array_map(
            fn (string $relativePath): string => sprintf('%s/%s', $this->directory, $relativePath),
            ['a.txt', 'b.txt', 'k.txt', 'm.txt', 'sub/c.txt', 'z.txt'],
        ), $result);
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenBenchWithThreeRuns_reportsEveryRunWithMedianAndSpread(): void
    {
        // Arrange
        $file = $this->writeFile('a.txt', [self::COMBAT_LOG_VERSION_10_1_0, self::UNIT_DIED_EVENT, self::UNPARSABLE_LINE]);

        // Act
        $exitCode = $this->runApplication(['bench', '--runs=3', $file]);

        // Assert
        /** @var array<string, mixed> $report */
        $report = json_decode($this->streamContents($this->stdout), true, flags: JSON_THROW_ON_ERROR);
        Assert::assertSame(Application::EXIT_OK, $exitCode);
        Assert::assertSame('', $this->streamContents($this->stderr));
        Assert::assertSame([1, 3, 2, 0, 1], [$report['files'], $report['lines'], $report['events'], $report['nulls'], $report['errors']]);
        Assert::assertIsArray($report['runs']);
        Assert::assertCount(3, $report['runs']);
        Assert::assertIsFloat($report['median_lines_per_second']);
        Assert::assertIsArray($report['spread']);
        Assert::assertArrayHasKey('max_minus_min_over_median', $report['spread']);
        Assert::assertIsString($report['timed_region']);
        Assert::assertSame(PHP_VERSION, $report['php_version']);
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenBenchWithZeroRuns_returnsUsageExitCode(): void
    {
        // Arrange
        $file = $this->writeFile('a.txt', [self::UNIT_DIED_EVENT]);

        // Act
        $exitCode = $this->runApplication(['bench', '--runs=0', $file]);

        // Assert
        Assert::assertSame(Application::EXIT_USAGE, $exitCode);
        Assert::assertSame('', $this->streamContents($this->stdout));
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenMissingPath_returnsUsageExitCode(): void
    {
        // Act
        $exitCode = $this->runApplication(['dump', sprintf('%s/missing.txt', $this->directory)]);

        // Assert
        Assert::assertSame(Application::EXIT_USAGE, $exitCode);
        Assert::assertStringContainsString('No such file or directory', $this->streamContents($this->stderr));
    }

    #[Test]
    #[Group('Cli')]
    public function run_givenUnknownCommand_returnsUsageExitCode(): void
    {
        // Act
        $exitCode = $this->runApplication(['parse', 'a.txt']);

        // Assert
        Assert::assertSame(Application::EXIT_USAGE, $exitCode);
        Assert::assertStringStartsWith('Usage:', $this->streamContents($this->stderr));
    }

    /**
     * @param list<string> $arguments
     */
    private function runApplication(array $arguments): int
    {
        return new Application($this->stdout, $this->stderr)->run($arguments);
    }

    /**
     * @param list<string> $lines
     */
    private function writeFile(string $relativePath, array $lines): string
    {
        $path = sprintf('%s/%s', $this->directory, $relativePath);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), recursive: true);
        }

        file_put_contents($path, implode("\n", $lines) . "\n");

        return $path;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function decodedStdoutLines(): array
    {
        $lines = [];
        foreach (explode("\n", rtrim($this->streamContents($this->stdout), "\n")) as $line) {
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $lines[] = $decoded;
        }

        return $lines;
    }

    /**
     * @param resource $stream
     */
    private function streamContents($stream): string
    {
        rewind($stream);

        return (string)stream_get_contents($stream);
    }

    /**
     * @return resource
     */
    private function openMemoryStream()
    {
        $stream = fopen('php://memory', 'w+b');
        Assert::assertNotFalse($stream);

        return $stream;
    }
}
