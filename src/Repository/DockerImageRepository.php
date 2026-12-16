<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DockerImage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Ulid;

/**
 * @extends ServiceEntityRepository<DockerImage>
 *
 * @method DockerImage|null find($id, $lockMode = null, $lockVersion = null)
 * @method DockerImage|null findOneBy(array $criteria, array $orderBy = null)
 * @method DockerImage[]    findAll()
 * @method DockerImage[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class DockerImageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DockerImage::class);
    }

    /**
     * The images by the number of installations that use them.
     *
     * @return list<array{id: Ulid, organization: string, repository: string, tags: int, installations: int}>
     */
    public function findMostUsed(int $limit): array
    {
        return $this->createQueryBuilder('di')
            ->select('di.id', 'di.organization', 'di.repository', 'COUNT(DISTINCT t.id) AS tags', 'COUNT(DISTINCT i.id) AS installations')
            ->join('di.dockerImageTags', 't')
            ->join('t.installations', 'i')
            ->groupBy('di.id, di.organization, di.repository')
            ->orderBy('installations', \SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }
}
