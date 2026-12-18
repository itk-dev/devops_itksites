<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\PhpRelease;
use App\Entity\StatsSnapshot;
use App\Service\DashboardStats;
use Doctrine\ORM\EntityManagerInterface;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class DashboardStatsTest extends KernelTestCase
{
    use RefreshDatabaseTrait;

    #[DataProvider('eolProvider')]
    public function testItParsesTheEndOfLifeMonth(string $eol, ?string $expected): void
    {
        $this->assertSame($expected, DashboardStats::parseEol($eol)?->format('Y-m-d'));
    }

    public static function eolProvider(): iterable
    {
        yield 'month with day count' => ['01/2027 (in +47 days)', '2027-01-31'];
        yield 'expired' => ['07/2023 Expired', '2023-07-31'];
        yield 'leap year' => ['02/2028', '2028-02-29'];
        yield 'empty' => ['', null];
        yield 'no month' => ['unknown', null];
    }

    /**
     * The fixtures have the php.net releases of each branch, and the sites
     * run older patch releases.
     */
    public function testThePhpVersionsHaveTheEndOfLifeAndStatusOfTheirBranch(): void
    {
        $rows = [];
        foreach (self::getContainer()->get(DashboardStats::class)->phpVersions() as $row) {
            $rows[$row['version']] = [$row['eol']?->format('Y-m-d'), $row['status']];
        }

        $this->assertSame(['2028-12-31', PhpRelease::INSECURE], $rows['8.4.5']);
        $this->assertSame(['2027-12-31', PhpRelease::OUTDATED], $rows['8.3.30']);
        $this->assertSame(['2027-12-31', null], $rows['8.3']);
        $this->assertSame(['2025-12-31', PhpRelease::UNSUPPORTED], $rows['8.1']);
    }

    /**
     * The fixtures have a container in a restart loop, one that compose does
     * not manage and one without a finding. An untagged image alone is not
     * counted.
     */
    public function testItCountsTheContainersWithFindings(): void
    {
        $this->assertSame(2, self::getContainer()->get(DashboardStats::class)->containersWithFindings());
    }

    /**
     * Each listed repository has advisories or a support end within SOON, and
     * the repositories with ended support come first.
     */
    public function testItListsTheRepositoriesToUpgrade(): void
    {
        $rows = self::getContainer()->get(DashboardStats::class)->repositoriesToUpgrade();

        $this->assertNotEmpty($rows, 'The fixtures have repositories with advisories.');

        $soon = new \DateTimeImmutable(DashboardStats::SOON);
        $now = new \DateTimeImmutable();
        $ended = [];
        foreach ($rows as $row) {
            $eol = array_filter([$row['frameworkEol'], $row['phpEol']]);
            $this->assertTrue($row['advisories'] > 0 || [] !== array_filter($eol, static fn (\DateTimeImmutable $date): bool => $date < $soon), (string) $row['repo']);
            $this->assertGreaterThan(0, $row['installations']);
            $ended[] = [] !== array_filter($eol, static fn (\DateTimeImmutable $date): bool => $date < $now);
        }

        $sorted = $ended;
        rsort($sorted);
        $this->assertSame($sorted, $ended, 'Repositories with ended support come first.');
    }

    /**
     * The change is from the oldest snapshot in the last 30 days to the live
     * number, and there is no change without an earlier snapshot.
     */
    public function testTheTrendsChangeIsFromTheOldestSnapshotInThePeriod(): void
    {
        $stats = self::getContainer()->get(DashboardStats::class);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // Without the fixture snapshots, so the test controls the series.
        $entityManager->createQuery(sprintf('DELETE FROM %s s', StatsSnapshot::class))->execute();

        $this->assertNull($stats->trends()['servers']['change']);

        foreach (['-40 days' => 100, '-20 days' => 1, '-10 days' => 50] as $day => $servers) {
            $entityManager->persist(new StatsSnapshot(new \DateTimeImmutable($day.' midnight'))->setMetrics(['servers' => $servers]));
        }
        $entityManager->flush();

        $trend = $stats->trends()['servers'];
        $this->assertSame($trend['now'] - 1, $trend['change']);
        $this->assertSame([100, 1, 50, $trend['now']], array_values($trend['series']));
    }
}
