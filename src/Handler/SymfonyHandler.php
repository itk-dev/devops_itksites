<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;
use App\Service\InstallationFactory;
use App\Service\PackageVersionFactory;
use App\Types\DetectionType;
use App\Types\FrameworkTypes;
use App\Utils\HarvesterContainers;

/**
 * Handler for DetectionResult off type "symfony".
 */
readonly class SymfonyHandler implements DetectionResultHandlerInterface
{
    /**
     * DirectoryHandler constructor.
     */
    public function __construct(
        private PackageVersionFactory $packageVersionFactory,
        private InstallationFactory $installationFactory,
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
            $installation->setType(FrameworkTypes::SYMFONY);

            $installation->setComposerVersion($data->composerVersion ?? null);
            $installation->setFrameworkVersion($data->symfony->version ?? null);
            $installation->setEol($data->symfony->eof ?? '');
            if (isset($data->symfony->lts)) {
                $lts = 'Yes' === $data->symfony->lts;
                $installation->setLts($lts);
            }
            $installation->setPhpVersion($data->symfony->phpVersion ?? null);

            if (isset($data->packages->installed)) {
                $this->packageVersionFactory->setPackageVersions($installation, $data->packages->installed);
            } else {
                $this->packageVersionFactory->setPackageVersions($installation, []);
            }
        } catch (\JsonException) {
            // @TODO log exceptions
        }
    }

    public function supports(DetectionResult $detectionResult): bool
    {
        return DetectionType::SYMFONY === $detectionResult->getType()
            && in_array($detectionResult->getHarvesterMajorVersion(), [1, 2], true);
    }

    /**
     * Harvester 2.x sends the output of "bin/console about" for each container.
     * The composer result has the packages, and the php result has the PHP
     * version.
     */
    private function handleVersion2(DetectionResult $detectionResult): void
    {
        $container = HarvesterContainers::main($detectionResult);
        if (null === $container) {
            return;
        }

        $symfony = $container->about->Symfony ?? null;
        if (!is_object($symfony) || !isset($symfony->Version)) {
            $detectionResult->addProcessingError('The result has no Symfony version');

            return;
        }

        $installation = $this->installationFactory->getInstallation($detectionResult);
        $installation->setType(FrameworkTypes::SYMFONY);
        $installation->setFrameworkVersion((string) $symfony->Version);

        if (isset($symfony->{'Long-Term Support'})) {
            $installation->setLts('Yes' === $symfony->{'Long-Term Support'});
        }

        // ponytail: 2.x sends no end of life, so the value from 1.x stays. Set it
        // here when the harvester adds it to the about output.
        if (isset($symfony->{'End of life'})) {
            $installation->setEol((string) $symfony->{'End of life'});
        }
    }
}
