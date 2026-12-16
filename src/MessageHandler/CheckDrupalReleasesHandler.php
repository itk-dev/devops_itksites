<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\CheckDrupalPackageRelease;
use App\Message\CheckDrupalReleases;
use App\Repository\PackageRepository;
use App\Service\DrupalPackageLinker;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Reconciles module/package links, then fans out one check per drupal/* package
 * so failures are isolated and retried per package.
 *
 * Each check starts with an empty drupal.org cache, so it sees new releases
 * at once. The cache only saves requests within one check.
 */
#[AsMessageHandler]
final readonly class CheckDrupalReleasesHandler
{
    private const string VENDOR = 'drupal';

    public function __construct(
        private DrupalPackageLinker $drupalPackageLinker,
        private PackageRepository $packageRepository,
        private EntityManagerInterface $entityManager,
        private MessageBusInterface $messageBus,
        #[Target('cache.drupal_org')]
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function __invoke(CheckDrupalReleases $message): void
    {
        $this->cache->clear();
        $this->drupalPackageLinker->linkAll();
        $this->entityManager->flush();

        foreach ($this->packageRepository->findBy(['vendor' => self::VENDOR]) as $package) {
            $this->messageBus->dispatch(new CheckDrupalPackageRelease($package->getId()));
        }
    }
}
