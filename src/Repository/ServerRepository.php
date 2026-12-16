<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Server;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Server|null find($id, $lockMode = null, $lockVersion = null)
 * @method Server|null findOneBy(array $criteria, array $orderBy = null)
 * @method Server[]    findAll()
 * @method Server[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 *
 * @extends ServiceEntityRepository<Server>
 */
class ServerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Server::class);
    }

    /**
     * @return array<string, int> System => number of servers, newest system first
     */
    public function countBySystem(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('s.system', 'COUNT(s.id) AS servers')
            ->groupBy('s.system')
            ->orderBy('s.system', \SortDirection::Descending)
            ->getQuery()
            ->getArrayResult();

        return array_column(array_map(static fn (array $row): array => [$row['system'], (int) $row['servers']], $rows), 1, 0);
    }

    /**
     * The servers that the harvester has reported from, but not since $since,
     * the oldest contact first. Servers that it never reported from (for
     * example database servers) are not included.
     *
     * @return list<Server>
     */
    public function findNotContactedSince(\DateTimeImmutable $since): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.lastContactAt < :since')
            ->setParameter('since', $since)
            ->orderBy('s.lastContactAt', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }
}
