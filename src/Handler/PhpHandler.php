<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;
use App\Service\InstallationFactory;
use App\Types\DetectionType;
use App\Utils\HarvesterContainers;

/**
 * Handler for DetectionResult of type "php", which harvester 2.x sends.
 *
 * Only the PHP version is stored. The extensions and the ini values stay in
 * the detection result.
 */
readonly class PhpHandler implements DetectionResultHandlerInterface
{
    public function __construct(
        private InstallationFactory $installationFactory,
    ) {
    }

    public function handleResult(DetectionResult $detectionResult): void
    {
        $container = HarvesterContainers::main($detectionResult);
        if (null === $container) {
            return;
        }

        // The site is served by PHP-FPM, so its version comes first.
        $version = $container->fpm->version ?? $container->cli->version ?? null;
        if (!is_string($version)) {
            $detectionResult->addProcessingError('The result has no PHP version');

            return;
        }

        $this->installationFactory->getInstallation($detectionResult)->setPhpVersion($version);
    }

    public function supports(DetectionResult $detectionResult): bool
    {
        return DetectionType::PHP === $detectionResult->getType()
            && 2 === $detectionResult->getHarvesterMajorVersion();
    }
}
