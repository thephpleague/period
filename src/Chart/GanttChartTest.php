<?php

/**
 * League.Period (https://period.thephpleague.com)
 *
 * (c) Ignace Nyamagana Butera <nyamsprod@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace League\Period\Chart;

use DateTime;
use DateTimeImmutable;
use League\Period\Bounds;
use League\Period\Period;
use League\Period\Sequence;
use PHPUnit\Framework\TestCase;

use function explode;
use function fopen;
use function rewind;
use function rtrim;
use function str_repeat;
use function stream_get_contents;

use const PHP_EOL;

final class GanttChartTest extends TestCase
{
    private GanttChart $graph;

    /** @var resource */
    private $stream;

    protected function setUp(): void
    {
        $this->stream = $this->setStream();
        $this->graph = new GanttChart(new GanttChartConfig(output: new StreamOutput($this->stream, Terminal::Posix), colors: [Color::Red]));
    }

    /**
     * @return resource
     */
    private function setStream()
    {
        /** @var resource $stream */
        $stream = fopen('php://memory', 'r+');

        return $stream;
    }

    public function testDisplayEmptyDataset(): void
    {
        $this->graph->stroke(new Dataset());
        rewind($this->stream);
        $data = stream_get_contents($this->stream);

        self::assertSame('', $data);
    }

    public function testDisplayPeriods(): void
    {
        $this->graph->stroke(new Dataset([
            ['A', Period::fromDate(new DateTime('2018-01-01'), new DateTime('2018-01-15'))],
            ['B', Period::fromDate(new DateTime('2018-01-15'), new DateTime('2018-02-01'))],
        ]));

        rewind($this->stream);
        /** @var string $data */
        $data = stream_get_contents($this->stream);

        self::assertStringContainsString('A [--------------------------)', $data);
        self::assertStringContainsString('B                            [-------------------------------)', $data);
    }

    public function testDisplaySequence(): void
    {
        $dataset = new Dataset([
            ['A', new Sequence(Period::fromDate(new DateTimeImmutable('2018-01-01'), new DateTimeImmutable('2018-01-15')))],
            ['B', new Sequence(Period::fromDate(new DateTimeImmutable('2018-01-15'), new DateTimeImmutable('2018-02-01')))],
        ]);

        $this->graph->stroke($dataset);

        rewind($this->stream);
        /** @var string $data */
        $data = stream_get_contents($this->stream);

        self::assertStringContainsString('A [--------------------------)', $data);
        self::assertStringContainsString('B                            [-------------------------------)', $data);
    }

    public function testDisplayEmptySequence(): void
    {
        $dataset = new Dataset();
        $dataset->append('sequenceA', new Sequence());
        $dataset->append('sequenceB', new Sequence());
        $this->graph->stroke($dataset);

        rewind($this->stream);
        /** @var string $data */
        $data = stream_get_contents($this->stream);

        self::assertStringContainsString('sequenceA                                  ', $data);
        self::assertStringContainsString('sequenceB                                  ', $data);
    }

    public function testDisplayPeriodsOnTheConfiguredWidth(): void
    {
        $dataset = new Dataset([
            ['A', Period::fromDate('2026-01-05', '2026-01-12')],
            ['B', Period::fromDate('2026-01-12', '2026-01-19')],
            ['C', Period::fromDate('2026-01-19', '2026-01-26')],
        ]);

        self::assertSame([
            ' A [------------------)                                        ',
            ' B                     [------------------)                    ',
            ' C                                         [------------------)',
        ], $this->lines($dataset));
    }

    public function testDisplayInstants(): void
    {
        $dataset = new Dataset([
            ['A', Period::fromDate('2026-01-01', '2026-01-31')],
            ['B', Period::fromDate('2026-01-01', '2026-01-01', Bounds::IncludeAll)],
            ['C', Period::fromDate('2026-01-11', '2026-01-11', Bounds::IncludeAll)],
            ['D', Period::fromDate('2026-01-31', '2026-01-31', Bounds::IncludeAll)],
        ]);

        self::assertSame([
            ' A [----------------------------------------------------------)',
            ' B ]                                                           ',
            ' C                     ]                                       ',
            ' D                                                            ]',
        ], $this->lines($dataset));
    }

    public function testDisplayASingleInstant(): void
    {
        $dataset = new Dataset([['A', Period::fromDate('2026-01-01', '2026-01-01', Bounds::IncludeAll)]]);

        self::assertSame([' A ]'.str_repeat(' ', 59)], $this->lines($dataset));
    }

    /**
     * @return array<string>
     */
    private function lines(Dataset $dataset): array
    {
        $graph = new GanttChart(GanttChartConfig::fromStream($this->stream, Terminal::Colorless));
        $graph->stroke($dataset);
        rewind($this->stream);

        return explode(PHP_EOL, rtrim((string) stream_get_contents($this->stream), PHP_EOL));
    }

    public function testConstructor(): void
    {
        $graph = new GanttChart(new GanttChartConfig(new StreamOutput(STDOUT, Terminal::Posix)));

        self::assertSame([Color::Reset], $graph->config->colors);
    }
}
