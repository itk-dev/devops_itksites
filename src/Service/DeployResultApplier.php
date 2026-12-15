<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\DeployResult;
use App\Repository\InstallationRepository;
use App\Repository\ServerRepository;
use App\Types\CodeSourceType;

/**
 * Applies a deploy result to the installation it describes.
 *
 * Kept apart from the message handler so that stored deploy results can be
 * replayed after the derived tables have been rebuilt.
 *
 * Like the detection results, a deploy result is processed only when all that
 * it refers to is known. Otherwise it records why, and it stays unprocessed
 * until an identical report or a replay applies it.
 */
readonly class DeployResultApplier
{
    public function __construct(
        private ServerRepository $serverRepository,
        private InstallationRepository $installationRepository,
        private GitTagFactory $gitTagFactory,
    ) {
    }

    public function apply(DeployResult $deployResult): void
    {
        // Each run records its own problems, so a replay shows the current state.
        $deployResult->setProcessingErrors([]);

        // Pipelines deploy only to registered servers, so the server is normally
        // known. If it is not, the result waits until the server is registered.
        $server = $deployResult->getServer() ?? $this->serverRepository->findOneBy(['name' => $deployResult->getServerName()]);

        if (null === $server) {
            $deployResult->addProcessingError(sprintf('Unknown server "%s"', $deployResult->getServerName()));

            return;
        }

        $deployResult->setServer($server);

        // An installation cannot be created from here: it requires a detection
        // result, and one invented by a deployment would be removed by the next
        // directory scan anyway. A site deployed before the harvester has ever
        // scanned it is picked up by the next deployment, or by a replay.
        $installation = $this->installationRepository->findOneBy([
            'rootDir' => $deployResult->getRootDir(),
            'server' => $server,
        ]);

        if (null === $installation) {
            $deployResult->addProcessingError(sprintf('No installation at "%s"', $deployResult->getRootDir()));

            return;
        }

        $gitTag = $this->gitTagFactory->resolveGitTag($deployResult->getRepoUrl(), $deployResult->getTag());

        if (null === $gitTag) {
            $deployResult->addProcessingError(sprintf('Cannot resolve tag "%s" of "%s"', $deployResult->getTag(), $deployResult->getRepoUrl()));

            return;
        }

        $gitTag->addInstallation($installation);

        // Deliberately no git changes: a deployment has no working copy, so it
        // cannot say whether one is clean, and "0 changes" reads as a claim that
        // it is.
        $installation->setCodeSource(CodeSourceType::ARTIFACT);

        $deployResult->setProcessedAt(new \DateTimeImmutable());
    }
}
