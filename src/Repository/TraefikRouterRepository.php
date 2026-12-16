<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Server;
use App\Entity\TraefikRouter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TraefikRouter>
 */
class TraefikRouterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TraefikRouter::class);
    }

    public function deleteByServer(Server $server): void
    {
        $this->createQueryBuilder('r')
            ->delete()
            ->where('r.server = :server')
            ->setParameter('server', $server->getId()?->toBinary())
            ->getQuery()
            ->execute();
    }
}
