<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\StatsSnapshot;
use App\Event\PrePurgeEvent;
use App\Repository\StatsSnapshotRepository;
use App\Service\DashboardStats;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Stores the dashboard numbers of today before the daily purge removes old
 * data, so the snapshots follow the schedule of app:data:purge. A second
 * purge on the same day replaces the numbers of the day.
 */
#[AsEventListener]
final readonly class TakeStatsSnapshotListener
{
    public function __construct(
        private DashboardStats $stats,
        private StatsSnapshotRepository $repository,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(PrePurgeEvent $event): void
    {
        // A failed snapshot costs one day of trends. It must not stop the
        // purge, so it is logged and not thrown.
        try {
            $today = new \DateTimeImmutable('today');
            $snapshot = $this->repository->findOneBy(['day' => $today]) ?? new StatsSnapshot($today);
            $snapshot->setMetrics($this->stats->metrics());

            $this->entityManager->persist($snapshot);
            $this->entityManager->flush();
        } catch (\Throwable $throwable) {
            $this->logger->error('Could not store the stats snapshot: {message}', [
                'message' => $throwable->getMessage(),
                'exception' => $throwable,
            ]);
        }
    }
}
