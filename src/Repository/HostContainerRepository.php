<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HostContainer;
use App\Entity\Server;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HostContainer>
 */
class HostContainerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HostContainer::class);
    }

    public function deleteByServer(Server $server): void
    {
        $this->createQueryBuilder('c')
            ->delete()
            ->where('c.server = :server')
            ->setParameter('server', $server->getId()?->toBinary())
            ->getQuery()
            ->execute();
    }

    /**
     * The number of containers with a finding that needs action. An untagged
     * image alone is not counted: it is normal until the next deploy.
     */
    public function countWithFindings(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.finding IS NOT NULL')
            ->andWhere('c.finding != :untagged')
            ->setParameter('untagged', HostContainer::UNTAGGED_IMAGE)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
