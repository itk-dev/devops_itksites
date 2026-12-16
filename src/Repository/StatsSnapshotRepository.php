<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\StatsSnapshot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StatsSnapshot>
 */
class StatsSnapshotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatsSnapshot::class);
    }

    /**
     * The value of each metric on each day since $since, oldest first.
     *
     * @return array<string, array<string, int>> Metric => ("YYYY-MM-DD" => value)
     */
    public function findSeriesSince(\DateTimeImmutable $since): array
    {
        /** @var list<StatsSnapshot> $snapshots */
        $snapshots = $this->createQueryBuilder('s')
            ->where('s.day >= :since')
            ->setParameter('since', $since, Types::DATE_IMMUTABLE)
            ->orderBy('s.day', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        $series = [];
        foreach ($snapshots as $snapshot) {
            foreach ($snapshot->getMetrics() as $metric => $value) {
                $series[$metric][$snapshot->getDay()->format('Y-m-d')] = $value;
            }
        }

        return $series;
    }
}
