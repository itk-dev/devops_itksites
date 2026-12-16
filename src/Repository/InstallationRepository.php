<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Installation;
use App\Entity\Server;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Installation|null find($id, $lockMode = null, $lockVersion = null)
 * @method Installation|null findOneBy(array $criteria, array $orderBy = null)
 * @method Installation[]    findAll()
 * @method Installation[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 *
 * @extends ServiceEntityRepository<Installation>
 */
class InstallationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Installation::class);
    }

    public function findByRootDirAndServer(string $rootDir, Server $server): ?Installation
    {
        return $this->createQueryBuilder('i')
            ->andWhere(':rootDir LIKE CONCAT(i.rootDir, \'/%\') OR :rootDir = i.rootDir')
            ->setParameter('rootDir', $rootDir)
            ->andWhere('i.server = :server')
            ->setParameter('server', $server->getId()->toBinary())
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * The number of installations with a Drupal project version that
     * drupal.org marks as insecure.
     */
    public function countWithInsecureDrupalVersion(): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COUNT(DISTINCT i.id)')
            ->join('i.packageVersions', 'pv')
            ->where('pv.drupalInsecure = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countWithAbandonedPackage(): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COUNT(DISTINCT i.id)')
            ->join('i.packageVersions', 'pv')
            ->join('pv.package', 'p')
            ->where('p.abandoned = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countWithGitChanges(): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->where('i.gitChangesCount > 0')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * The installations of a git repository, with their tag and repository.
     *
     * @return list<Installation>
     */
    public function findWithGitRepo(): array
    {
        return $this->createQueryBuilder('i')
            ->addSelect('t', 'r')
            ->join('i.gitTag', 't')
            ->join('t.repo', 'r')
            ->getQuery()
            ->getResult();
    }
}
