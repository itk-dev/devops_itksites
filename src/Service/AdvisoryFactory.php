<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Advisory;
use App\Entity\Installation;
use App\Entity\Package;
use App\Entity\PackageVersion;
use App\Repository\AdvisoryRepository;
use Composer\Semver\Semver;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AdvisoryFactory
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AdvisoryRepository $advisoryRepository,
        private readonly LoggerInterface $logger,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * Sets the advisories of the installation. These are the advisories that its
     * composer audit reports, so the ignores of the project apply, and the
     * drupal.org advisories of its package versions. Without an audit, the
     * installation keeps the composer advisories of its last audit.
     *
     * The audit also attaches each advisory to all the package versions that it
     * affects, also the versions that no other site reports it for.
     *
     * @return list<string> why advisories of the audit were skipped, for the detection result
     */
    public function setAdvisories(Installation $installation, ?object $audit): array
    {
        $skipped = [];
        $audited = null === $audit ? null : [];
        if (isset($audit->advisories) && is_object($audit->advisories)) {
            foreach ($audit->advisories as $package => $advisories) {
                foreach ($advisories as $advisory) {
                    $packageVersion = $this->getInstalledPackageVersion($installation, $advisory->packageName);
                    // The audit can name packages the harvester did not list,
                    // e.g. when it reports "packages": "unknown".
                    if (null === $packageVersion) {
                        $this->logger->warning('Skipped advisory {advisory} for {package}, which installation {installation} does not list', [
                            'advisory' => $advisory->advisoryId,
                            'package' => $advisory->packageName,
                            'installation' => (string) $installation,
                        ]);
                        $skipped[] = sprintf('Skipped advisory %s for %s, which the installation does not list', $advisory->advisoryId, $advisory->packageName);
                        continue;
                    }
                    $existing = $this->advisoryRepository->findOneBy(['advisoryId' => $advisory->advisoryId]);
                    $entity = $existing ?? new Advisory()->setAdvisoryId($advisory->advisoryId);

                    // Packagist changes advisories after it publishes them, e.g. it adds
                    // a CVE or widens the affected versions. Thus update the stored values.
                    if (isset($advisory->affectedVersions)) {
                        $entity->setAffectedVersions($advisory->affectedVersions);
                    }
                    if (isset($advisory->title)) {
                        $entity->setTitle($advisory->title);
                    }
                    if (isset($advisory->cve)) {
                        $entity->setCve($advisory->cve);
                    }
                    if (isset($advisory->link)) {
                        $entity->setLink($advisory->link);
                    }
                    if (isset($advisory->reportedAt)) {
                        try {
                            $reportedAt = new \DateTimeImmutable($advisory->reportedAt);
                        } catch (\Exception) {
                            $reportedAt = $entity->getReportedAt() ?? new \DateTimeImmutable('now');
                        }
                        $entity->setReportedAt($reportedAt);
                    }
                    if (!empty($advisory->sources)) {
                        $entity->setSources($advisory->sources);
                    }

                    // Persisted with the rest of the result, so one that does not fit would fail them all.
                    $reason = $this->unstorableReason($entity);
                    if (null !== $reason) {
                        if (null !== $existing) {
                            // Drop the changes so the stored advisory is flushed unchanged.
                            $this->entityManager->refresh($existing);
                        }
                        $skipped[] = $reason;
                        continue;
                    }

                    if (null === $existing) {
                        $this->entityManager->persist($entity);
                    }
                    // The audit reports this version as affected, so attach it also when the constraint does not match.
                    $entity->addPackageVersion($packageVersion);
                    $audited[] = $entity;

                    $this->setAdvisoryForAffectedVersions($packageVersion->getPackage(), $entity);
                }
            }
        }

        $advisories = $audited ?? $installation->getAdvisories()->filter(static fn (Advisory $advisory): bool => !$advisory->isFromDrupalOrg())->toArray();
        foreach ($installation->getPackageVersions() as $packageVersion) {
            foreach ($packageVersion->getAdvisories() as $advisory) {
                if ($advisory->isFromDrupalOrg()) {
                    $advisories[] = $advisory;
                }
            }
        }
        $installation->setAdvisories($advisories);

        return $skipped;
    }

    /**
     * Why the advisory does not fit the database, or null when it does. Only
     * the advisory id and CVE have a fixed size, so only values that cannot be
     * real ids are refused. Logged as an error: prod writes nothing below it.
     */
    public function unstorableReason(Advisory $advisory): ?string
    {
        $violations = $this->validator->validate($advisory);
        if (0 === count($violations)) {
            return null;
        }

        $this->logger->error('Skipped advisory {advisory}, which does not fit the database: {violations}', [
            'advisory' => $advisory->getAdvisoryId(),
            'violations' => (string) $violations,
        ]);

        return sprintf('Skipped advisory %s, which does not fit the database: %s', $advisory->getAdvisoryId(), trim((string) $violations));
    }

    private function getInstalledPackageVersion(Installation $installation, string $vendorPackage): ?PackageVersion
    {
        [$vendor, $name] = explode('/', $vendorPackage);

        /** @var PackageVersion $packageVersion */
        foreach ($installation->getPackageVersions() as $packageVersion) {
            $package = $packageVersion->getPackage();
            if ($vendor === $package->getVendor() && $name === $package->getName()) {
                return $packageVersion;
            }
        }

        return null;
    }

    /**
     * Attaches the advisory to every version of the package its affected versions constraint matches.
     * Versions Composer cannot parse, e.g. a git checkout's "11.3.x-dev f509c89", are skipped.
     */
    public function setAdvisoryForAffectedVersions(Package $package, Advisory $advisory): void
    {
        foreach ($package->getPackageVersions() as $packageVersion) {
            try {
                if (Semver::satisfies($packageVersion->getVersion(), $advisory->getAffectedVersions())) {
                    $advisory->addPackageVersion($packageVersion);
                }
            } catch (\UnexpectedValueException) {
                continue;
            }
        }
    }
}
