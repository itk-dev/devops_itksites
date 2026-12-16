<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;
use App\Service\AdvisoryFactory;
use App\Service\InstallationFactory;
use App\Service\ModuleVersionFactory;
use App\Service\PackageVersionFactory;
use App\Types\DetectionType;
use App\Types\FrameworkTypes;
use App\Utils\HarvesterContainers;

/**
 * Handler for DetectionResult off type "drupal".
 */
readonly class DrupalHandler implements DetectionResultHandlerInterface
{
    /**
     * DirectoryHandler constructor.
     */
    public function __construct(
        private InstallationFactory $installationFactory,
        private PackageVersionFactory $packageVersionFactory,
        private ModuleVersionFactory $moduleVersionFactory,
        private AdvisoryFactory $advisoryFactory,
    ) {
    }

    public function handleResult(DetectionResult $detectionResult): void
    {
        if (2 === $detectionResult->getHarvesterMajorVersion()) {
            $this->handleVersion2($detectionResult);

            return;
        }

        try {
            $data = \json_decode($detectionResult->getData(), false, 512, JSON_THROW_ON_ERROR);

            $installation = $this->installationFactory->getInstallation($detectionResult);

            $installation->setComposerVersion($data->composerVersion);
            $installation->setFrameworkVersion($data->version);
            $installation->setType(FrameworkTypes::DRUPAL);

            if (isset($data->packages->installed)) {
                $this->packageVersionFactory->setPackageVersions($installation, $data->packages->installed);
            }

            if (isset($data->modules)) {
                $this->moduleVersionFactory->setModuleVersions($installation, $data->modules);
                if (!isset($data->packages->installed)) {
                    $this->packageVersionFactory->setPackageVersionsFromModules($installation);
                }
            }

            // No audit here, so only the drupal.org advisories follow the new package versions.
            $this->advisoryFactory->setAdvisories($installation, null);
        } catch (\JsonException) {
            // @TODO log exceptions
        }
    }

    public function supports(DetectionResult $detectionResult): bool
    {
        return DetectionType::DRUPAL === $detectionResult->getType()
            && in_array($detectionResult->getHarvesterMajorVersion(), [1, 2], true);
    }

    /**
     * Harvester 2.x sends only the modules of each container. The composer
     * result has the packages and the Composer version.
     */
    private function handleVersion2(DetectionResult $detectionResult): void
    {
        $container = HarvesterContainers::main($detectionResult);
        if (null === $container) {
            return;
        }

        if (!isset($container->modules) || !is_object($container->modules)) {
            $detectionResult->addProcessingError('The result has no modules');

            return;
        }

        $installation = $this->installationFactory->getInstallation($detectionResult);
        $installation->setType(FrameworkTypes::DRUPAL);

        $this->moduleVersionFactory->setModuleVersions($installation, $container->modules);

        foreach ($container->modules as $module) {
            if ('Core' === ($module->package ?? null)) {
                $installation->setFrameworkVersion((string) $module->version);
                break;
            }
        }
    }
}
