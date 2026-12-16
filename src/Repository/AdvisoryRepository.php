<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Advisory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Advisory>
 *
 * @method Advisory|null find($id, $lockMode = null, $lockVersion = null)
 * @method Advisory|null findOneBy(array $criteria, array $orderBy = null)
 * @method Advisory[]    findAll()
 * @method Advisory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AdvisoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Advisory::class);
    }

    public function save(Advisory $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Advisory $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function countReportedSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.reportedAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * The number of advisories reported in each month since $since, for the
     * months that have any. DQL has no date functions, so the month is the
     * first seven characters of the "YYYY-MM-DD HH:MM:SS" value.
     *
     * @return array<string, int> Keyed by "YYYY-MM"
     */
    public function countPerMonthSince(\DateTimeImmutable $since): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('SUBSTRING(a.reportedAt, 1, 7) AS month', 'COUNT(a.id) AS advisories')
            ->where('a.reportedAt >= :since')
            ->setParameter('since', $since)
            ->groupBy('month')
            ->getQuery()
            ->getArrayResult();

        return array_column(array_map(static fn (array $row): array => [$row['month'], (int) $row['advisories']], $rows), 1, 0);
    }
}
