<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;
use App\Service\GitTagFactory;
use App\Service\InstallationFactory;
use App\Types\CodeSourceType;
use App\Types\DetectionType;

/**
 * Handler for DetectionResult off type "git".
 */
readonly class GitHandler implements DetectionResultHandlerInterface
{
    /**
     * DirectoryHandler constructor.
     */
    public function __construct(
        private InstallationFactory $installationFactory,
        private GitTagFactory $gitCloneFactory,
    ) {
    }

    public function handleResult(DetectionResult $detectionResult): void
    {
        try {
            $data = $this->getData($detectionResult);
            $installation = $this->installationFactory->getInstallation($detectionResult);

            if (null === $data) {
                // An artifact deployment leaves no .git directory behind, so the
                // git detection reports nothing for it and we would clear a tag
                // that only the deployment can know. Clearing it would not merely
                // unlink it either: RemovedRelationsListener deletes a git tag,
                // and its repository, as soon as no installation points at it.
                if (CodeSourceType::ARTIFACT !== $installation->getCodeSource()) {
                    $installation->setGitTag(null);
                }

                return;
            }

            $this->gitCloneFactory->setGitCloneData($installation, $data);
        } catch (\JsonException) {
            // @TODO log exceptions
        }
    }

    public function supports(DetectionResult $detectionResult): bool
    {
        return DetectionType::GIT === $detectionResult->getType();
    }

    /**
     * Get data if remotes are set.
     *
     * The git harvester will send an empty result even for
     * "fatal: not a git repository (or any parent up to mount point /)"
     *
     * @throws \JsonException
     */
    private function getData(DetectionResult $result): ?object
    {
        if (empty($result->getData())) {
            return null;
        }

        $data = \json_decode($result->getData(), false, 512, JSON_THROW_ON_ERROR);

        if (empty($data->remotes) || 'unknown' === strtolower((string) $data->remotes[0])) {
            return null;
        }

        return $data;
    }
}
