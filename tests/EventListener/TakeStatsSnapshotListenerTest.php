<?php

declare(strict_types=1);

namespace App\Tests\EventListener;

use App\Entity\StatsSnapshot;
use App\Event\PrePurgeEvent;
use App\EventListener\TakeStatsSnapshotListener;
use App\Service\DashboardStats;
use Doctrine\ORM\EntityManagerInterface;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class TakeStatsSnapshotListenerTest extends KernelTestCase
{
    use RefreshDatabaseTrait;

    /**
     * A second purge on the same day replaces the snapshot of the day.
     */
    public function testItStoresOneSnapshotADay(): void
    {
        $listener = self::getContainer()->get(TakeStatsSnapshotListener::class);
        $repository = self::getContainer()->get(EntityManagerInterface::class)->getRepository(StatsSnapshot::class);

        $listener(new PrePurgeEvent(new \DateTimeImmutable('-30 days')));
        $listener(new PrePurgeEvent(new \DateTimeImmutable('-30 days')));

        $snapshots = $repository->findBy(['day' => new \DateTimeImmutable('today')]);
        $this->assertCount(1, $snapshots);
        $this->assertSame(self::getContainer()->get(DashboardStats::class)->metrics(), $snapshots[0]->getMetrics());
    }
}
