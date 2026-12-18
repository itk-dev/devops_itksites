<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PhpRelease;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PhpRelease>
 */
class PhpReleaseRepository extends ServiceEntityRepository
{
    /**
     * @var array<string, PhpRelease>|null
     */
    private ?array $byBranch = null;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PhpRelease::class);
    }

    /**
     * The release of the branch of $version, e.g. of "8.4" for "8.4.29". The
     * rows are read once: a page asks for each site on it.
     */
    public function findForVersion(string $version): ?PhpRelease
    {
        if (null === $this->byBranch) {
            $this->byBranch = [];
            foreach ($this->findAll() as $release) {
                $this->byBranch[$release->getBranch()] = $release;
            }
        }

        return $this->byBranch[PhpRelease::branchOf($version)] ?? null;
    }
}
