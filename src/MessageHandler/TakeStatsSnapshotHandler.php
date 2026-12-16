<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\StatsSnapshot;
use App\Message\TakeStatsSnapshot;
use App\Repository\StatsSnapshotRepository;
use App\Service\DashboardStats;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Stores the dashboard numbers of today. A second run on the same day
 * replaces them, so the last run of the day wins.
 */
#[AsMessageHandler]
final readonly class TakeStatsSnapshotHandler
{
    public function __construct(
        private DashboardStats $stats,
        private StatsSnapshotRepository $repository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(TakeStatsSnapshot $message): void
    {
        $today = new \DateTimeImmutable('today');
        $snapshot = $this->repository->findOneBy(['day' => $today]) ?? new StatsSnapshot($today);
        $snapshot->setMetrics($this->stats->metrics());

        $this->entityManager->persist($snapshot);
        $this->entityManager->flush();
    }
}
