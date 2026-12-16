<?php

declare(strict_types=1);

namespace App\Service\Drupal;

use App\Entity\Advisory;
use App\Entity\Package;
use App\Repository\AdvisoryRepository;
use App\Service\AdvisoryFactory;
use App\Utils\DrupalProject;
use App\Utils\DrupalVersion;
use Composer\Semver\Semver;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Records drupal.org release status on a drupal/* package's versions and
 * turns the security advisories behind insecure versions into Advisories.
 */
class ReleaseChecker
{
    private const string VENDOR = 'drupal';
    private const string SOURCE_NAME = 'Drupal';

    public function __construct(
        private readonly ReleaseHistoryClient $releaseHistoryClient,
        private readonly SecurityAdvisoryClient $securityAdvisoryClient,
        private readonly AdvisoryFactory $advisoryFactory,
        private readonly AdvisoryRepository $advisoryRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function check(Package $package): void
    {
        $name = (string) $package->getName();
        // Skip packages that are not drupal.org projects: drupal/core-recommended,
        // core-dev and the other core-* packages are Composer meta packages that
        // core publishes on Packagist (packages.drupal.org has none of them).
        // Machine names allow only lower-case letters, digits and underscores:
        // https://www.drupal.org/docs/develop/creating-modules/naming-and-placing-your-drupal-module
        if (self::VENDOR !== $package->getVendor() || str_contains($name, '-')) {
            return;
        }
        $project = DrupalProject::fromPackageName($name);

        $history = $this->releaseHistoryClient->fetch($project);
        $checkedAt = new \DateTimeImmutable();
        $insecureVersions = [];
        foreach ($package->getPackageVersions() as $packageVersion) {
            $release = $history?->get((string) $packageVersion->getVersion());
            $packageVersion
                ->setDrupalReleaseTerms($release?->terms)
                ->setDrupalInsecure($release->insecure ?? false)
                ->setDrupalReleaseCheckedAt($checkedAt);
            if ($packageVersion->isDrupalInsecure()) {
                $insecureVersions[] = (string) $packageVersion->getVersion();
            }
        }

        // An insecure version no advisory matches stays flagged without one.
        if ([] !== $insecureVersions) {
            foreach ($this->securityAdvisoryClient->fetch($project) as $securityAdvisory) {
                $constraint = DrupalVersion::constraintToComposer($securityAdvisory->affectedVersions);
                if ($this->matchesAny($insecureVersions, $constraint)) {
                    $advisory = $this->upsert($package, $securityAdvisory, $constraint);
                    if (null !== $advisory) {
                        $this->advisoryFactory->setAdvisoryForAffectedVersions($package, $advisory);
                        // A new advisory shows on the sites before their next audit, which then decides.
                        if ($this->entityManager->getUnitOfWork()->isScheduledForInsert($advisory)) {
                            foreach ($advisory->getPackageVersions() as $packageVersion) {
                                foreach ($packageVersion->getInstallations() as $installation) {
                                    $installation->addAdvisory($advisory);
                                }
                            }
                        }
                    }
                }
            }
        }

        $this->entityManager->flush();
    }

    /**
     * @param list<string> $versions
     */
    private function matchesAny(array $versions, string $constraint): bool
    {
        foreach ($versions as $version) {
            try {
                if (Semver::satisfies($version, $constraint)) {
                    return true;
                }
            } catch (\UnexpectedValueException) {
                continue;
            }
        }

        return false;
    }

    /**
     * Null when the advisory does not fit the database; flushing it would fail the whole package.
     */
    private function upsert(Package $package, SecurityAdvisory $securityAdvisory, string $constraint): ?Advisory
    {
        $existing = $this->advisoryRepository->findOneBy(['advisoryId' => $securityAdvisory->advisoryId]);
        $advisory = $existing ?? new Advisory()->setAdvisoryId($securityAdvisory->advisoryId);

        $advisory
            ->setAffectedVersions($constraint)
            ->setTitle($securityAdvisory->title)
            ->setLink($securityAdvisory->url)
            ->setReportedAt($securityAdvisory->created)
            ->setSources([['name' => self::SOURCE_NAME, 'remoteId' => $securityAdvisory->advisoryId]]);
        if (null !== $securityAdvisory->cve) {
            $advisory->setCve($securityAdvisory->cve);
        }

        if (null !== $this->advisoryFactory->unstorableReason($advisory)) {
            if (null !== $existing) {
                // Drop the changes so the stored advisory is flushed unchanged.
                $this->entityManager->refresh($existing);
            }

            return null;
        }

        if (null === $existing) {
            $this->entityManager->persist($advisory);
            $package->addAdvisory($advisory);
        }

        return $advisory;
    }
}
