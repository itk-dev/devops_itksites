<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Entity\StatsSnapshot;
use App\Message\TakeStatsSnapshot;
use App\MessageHandler\TakeStatsSnapshotHandler;
use App\Service\DashboardStats;
use Doctrine\ORM\EntityManagerInterface;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class TakeStatsSnapshotHandlerTest extends KernelTestCase
{
    use RefreshDatabaseTrait;

    /**
     * A second run on the same day replaces the snapshot of the day.
     */
    public function testItStoresOneSnapshotADay(): void
    {
        $handler = self::getContainer()->get(TakeStatsSnapshotHandler::class);
        $stats = self::getContainer()->get(DashboardStats::class);
        $repository = self::getContainer()->get(EntityManagerInterface::class)->getRepository(StatsSnapshot::class);

        $handler(new TakeStatsSnapshot());
        $handler(new TakeStatsSnapshot());

        $snapshots = $repository->findBy(['day' => new \DateTimeImmutable('today')]);
        $this->assertCount(1, $snapshots);
        $this->assertSame($stats->metrics(), $snapshots[0]->getMetrics());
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
