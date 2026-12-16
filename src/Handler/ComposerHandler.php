<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;
use App\Service\AdvisoryFactory;
use App\Service\InstallationFactory;
use App\Service\PackageVersionFactory;
use App\Types\DetectionType;
use App\Utils\HarvesterContainers;

/**
 * Handler for DetectionResult of type "composer", which harvester 2.x sends.
 * Harvester 1.x sent the same data as part of the docker, drupal and symfony
 * results.
 */
readonly class ComposerHandler implements DetectionResultHandlerInterface
{
    public function __construct(
        private InstallationFactory $installationFactory,
        private PackageVersionFactory $packageVersionFactory,
        private AdvisoryFactory $advisoryFactory,
    ) {
    }

    public function handleResult(DetectionResult $detectionResult): void
    {
        $container = HarvesterContainers::main($detectionResult);
        if (null === $container) {
            return;
        }

        $installation = $this->installationFactory->getInstallation($detectionResult);

        if (isset($container->version)) {
            $installation->setComposerVersion((string) $container->version);
        }

        // "unknown" when "composer outdated" failed. Then the packages from the
        // last good result stay.
        $installed = $container->outdated->installed ?? null;
        if (is_array($installed)) {
            $this->packageVersionFactory->setPackageVersions($installation, $installed);
        } else {
            $detectionResult->addProcessingError('The result has no package list, so the packages did not change');
        }

        if (isset($container->audit) && is_object($container->audit)) {
            foreach ($this->advisoryFactory->setAdvisories($installation, $container->audit) as $skipped) {
                $detectionResult->addProcessingError($skipped);
            }
        }
    }

    public function supports(DetectionResult $detectionResult): bool
    {
        return DetectionType::COMPOSER === $detectionResult->getType()
            && 2 === $detectionResult->getHarvesterMajorVersion();
    }
}
