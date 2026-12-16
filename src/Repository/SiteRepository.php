<?php

declare(strict_types=1);

namespace App\Repository;

use App\Admin\AdvisoryCountSort;
use App\Entity\Site;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Site|null find($id, $lockMode = null, $lockVersion = null)
 * @method Site|null findOneBy(array $criteria, array $orderBy = null)
 * @method Site[]    findAll()
 * @method Site[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 *
 * @extends ServiceEntityRepository<Site>
 */
class SiteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Site::class);
    }

    /**
     * Get unique primary domains from existing sites.
     */
    public function getPrimaryDomains(): array
    {
        return $this->createQueryBuilder('s')
            ->select('s.primaryDomain')
            ->orderBy('s.primaryDomain')
            ->distinct()
            ->getQuery()
            ->getResult(AbstractQuery::HYDRATE_SCALAR_COLUMN);
    }

    /**
     * The number of sites with advisories.
     */
    public function countWithAdvisories(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where(sprintf('(%s) > 0', AdvisoryCountSort::subQuery('s')))
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<string, int> PHP version => number of sites
     */
    public function countByPhpVersion(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('s.phpVersion', 'COUNT(s.id) AS sites')
            ->groupBy('s.phpVersion')
            ->getQuery()
            ->getArrayResult();

        return array_column(array_map(static fn (array $row): array => [(string) $row['phpVersion'], (int) $row['sites']], $rows), 1, 0);
    }

    /**
     * The PHP versions of the sites of each installation. The version is on
     * the site, from the containers of the installation.
     *
     * @return array<string, list<string>> Installation id => PHP versions
     */
    public function findPhpVersionsPerInstallation(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('i.id AS installation', 's.phpVersion')
            ->join('s.installation', 'i')
            ->getQuery()
            ->getArrayResult();

        $versions = [];
        foreach ($rows as $row) {
            $versions[(string) $row['installation']][] = (string) $row['phpVersion'];
        }

        return $versions;
    }
}
