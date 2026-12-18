<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;
use App\Entity\Installation;
use App\Service\AdvisoryFactory;
use App\Service\DockerImageTagFactory;
use App\Service\DomainFactory;
use App\Service\ModuleVersionFactory;
use App\Service\PackageVersionFactory;
use App\Service\SiteFactory;
use App\Types\DetectionType;
use App\Types\FrameworkTypes;
use App\Types\SiteType;

/**
 * Handler for DetectionResult off type "docker".
 */
readonly class DockerImageHandler implements DetectionResultHandlerInterface
{
    private const string PHP_CONTAINER = 'phpfpm';

    /**
     * DirectoryHandler constructor.
     */
    public function __construct(
        private DockerImageTagFactory $dockerImageTagFactory,
        private ModuleVersionFactory $moduleVersionFactory,
        private PackageVersionFactory $packageVersionFactory,
        private AdvisoryFactory $advisoryFactory,
        private SiteFactory $siteFactory,
        private DomainFactory $domainFactory,
    ) {
    }

    public function handleResult(DetectionResult $detectionResult): void
    {
        if (empty($detectionResult->getData())) {
            return;
        }

        try {
            $data = \json_decode($detectionResult->getData(), false, 512, JSON_THROW_ON_ERROR);

            $site = $this->siteFactory->getSite('', $detectionResult);
            $site->setDetectionResult($detectionResult);
            $site->setType(SiteType::DOCKER);
            // The php and symfony results have the patch level, the image name has not.
            $site->setPhpVersion($site->getInstallation()->getKnownPhpVersion() ?? $this->getPhpVersionFromContainers($data->containers));
            $site->setConfigFilePath('');

            $domains = $this->domainFactory->getDomains($data->domain, $site, $detectionResult);
            $site->setDomains($domains);

            $this->dockerImageTagFactory->setDockerImageTags($site->getInstallation(), $data->containers);

            foreach ($data->containers as $container) {
                if (isset($container->packages) && is_object($container->packages)) {
                    $this->packageVersionFactory->setPackageVersions($site->getInstallation(), $container->packages->installed);
                }
                if (isset($container->audit) && is_object($container->audit)) {
                    foreach ($this->advisoryFactory->setAdvisories($site->getInstallation(), $container->audit) as $skipped) {
                        $detectionResult->addProcessingError($skipped);
                    }
                }
                if (isset($container->drupal) && is_object($container->drupal)) {
                    $this->moduleVersionFactory->setModuleVersions($site->getInstallation(), $container->drupal);
                    if (!isset($container->packages) || !is_object($container->packages)) {
                        $this->packageVersionFactory->setPackageVersionsFromModules($site->getInstallation());
                    }
                    $this->setDrupal($site->getInstallation(), $container->drupal);
                }
                if (isset($container->symfony) && is_object($container->symfony)) {
                    $this->setSymfony($site->getInstallation(), $container->symfony);
                }
            }
        } catch (\JsonException) {
            // @TODO log exceptions
        }
    }

    public function supports(DetectionResult $detectionResult): bool
    {
        // The 2.x format is the 1.x format without the packages, audit, drupal
        // and symfony keys. Harvester 2.x sends those as separate results.
        return DetectionType::DOCKER === $detectionResult->getType()
            && in_array($detectionResult->getHarvesterMajorVersion(), [1, 2], true);
    }

    private function getPhpVersionFromContainers(array $containers): string
    {
        $matches = [];
        foreach ($containers as $container) {
            if (self::PHP_CONTAINER === $container->name) {
                \preg_match('/\d.+\d/', (string) $container->image, $matches);
            }
        }

        return $matches[0] ?? 'unknown';
    }

    private function setSymfony(Installation $installation, object $symfony): void
    {
        if (empty($symfony->version)) {
            return;
        }

        $installation->setType(FrameworkTypes::SYMFONY);
        $installation->setFrameworkVersion($symfony->version);

        if (isset($symfony->eof)) {
            $installation->setEol($symfony->eof);
        }
        if (isset($symfony->lts)) {
            $lts = 'Yes' === $symfony->lts;
            $installation->setLts($lts);
        }
        if (isset($symfony->phpVersion)) {
            $installation->setPhpVersion($symfony->phpVersion);
        }
    }

    private function setDrupal(Installation $installation, object $modules): void
    {
        foreach ($modules as $module) {
            if ('Core' === $module->package) {
                $installation->setFrameworkVersion($module->version);
                break;
            }
        }
        $installation->setType(FrameworkTypes::DRUPAL);
    }
}
