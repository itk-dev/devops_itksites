<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;
use App\Entity\HostContainer;
use App\Entity\Installation;
use App\Repository\DetectionResultRepository;
use App\Repository\HostContainerRepository;
use App\Types\DetectionType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Handler for DetectionResult of type "containers", which harvester 2.x sends
 * for each server. It replaces the containers of the server and gives each
 * container its most severe finding:
 *
 *  1. Restart loop: the container restarted RESTART_LOOP times or more.
 *  2. Leftover: another compose project in the same dir has newer containers.
 *  3. Orphan: the latest docker result of the installation does not list the
 *     service of the container.
 *  4. No installation: no installation has the dir of the compose project.
 *  5. Unmanaged: the container has no compose labels.
 *  6. Untagged image: the image has no tag.
 */
readonly class HostContainersHandler implements DetectionResultHandlerInterface
{
    /**
     * A container that restarted this many times is in a restart loop.
     * ponytail: a fixed count, not a rate; compare with the previous result if old counts give false alarms.
     */
    public const int RESTART_LOOP = 10;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private HostContainerRepository $hostContainerRepository,
        private DetectionResultRepository $detectionResultRepository,
    ) {
    }

    public function handleResult(DetectionResult $detectionResult): void
    {
        try {
            $data = \json_decode($detectionResult->getData(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $detectionResult->addProcessingError('The data is not valid JSON');

            return;
        }

        if (!isset($data->containers) || !is_array($data->containers)) {
            $detectionResult->addProcessingError('The data has no containers');

            return;
        }

        $server = $detectionResult->getServer();

        /** @var array<string, Installation> $installations */
        $installations = [];
        foreach ($server->getInstallations() as $installation) {
            $installations[self::dirKey((string) $installation->getRootDir())] = $installation;
        }

        // The creation time of the newest container of each compose project, for each dir.
        // ISO 8601 times in UTC sort as strings.
        /** @var array<string, array<string, string>> $newest */
        $newest = [];
        foreach ($data->containers as $item) {
            $dir = $item->compose->workingDir ?? null;
            if (null !== $dir) {
                $key = self::dirKey((string) $dir);
                $project = (string) ($item->compose->project ?? '');
                $newest[$key][$project] = max($newest[$key][$project] ?? '', (string) ($item->createdAt ?? ''));
            }
        }

        /** @var array<string, ?list<string>> $services the services of each installation, by root dir */
        $services = [];

        $this->hostContainerRepository->deleteByServer($server);

        foreach ($data->containers as $item) {
            $compose = $item->compose ?? null;
            $dir = isset($compose->workingDir) ? (string) $compose->workingDir : null;
            $project = isset($compose->project) ? (string) $compose->project : null;
            $installation = null !== $dir ? ($installations[self::dirKey($dir)] ?? null) : null;

            $container = new HostContainer()
                ->setServer($server)
                ->setDetectionResult($detectionResult)
                ->setInstallation($installation)
                ->setName((string) ($item->name ?? ''))
                ->setImage((string) ($item->image ?? ''))
                ->setImageTags(array_values(array_map(strval(...), (array) ($item->imageTags ?? []))))
                ->setState((string) ($item->state ?? ''))
                ->setExitCode((int) ($item->exitCode ?? 0))
                ->setRestartCount((int) ($item->restartCount ?? 0))
                ->setContainerCreatedAt(self::date($item->createdAt ?? null))
                ->setStartedAt(self::date($item->startedAt ?? null))
                ->setComposeProject($project)
                ->setComposeService(isset($compose->service) ? (string) $compose->service : null)
                ->setWorkingDir($dir);

            $container->setFinding(match (true) {
                $container->getRestartCount() >= self::RESTART_LOOP => HostContainer::RESTART_LOOP,
                null === $dir || null === $project => HostContainer::UNMANAGED,
                max($newest[self::dirKey($dir)]) > $newest[self::dirKey($dir)][$project] => HostContainer::LEFTOVER,
                null !== $installation && !$this->isService($installation, $container->getComposeService(), $services) => HostContainer::ORPHAN,
                null === $installation => HostContainer::NO_INSTALLATION,
                [] === $container->getImageTags() => HostContainer::UNTAGGED_IMAGE,
                default => null,
            });

            $this->entityManager->persist($container);
        }
    }

    public function supports(DetectionResult $detectionResult): bool
    {
        return DetectionType::CONTAINERS === $detectionResult->getType()
            && 2 === $detectionResult->getHarvesterMajorVersion();
    }

    /**
     * Whether the compose file of the installation has the service. The latest
     * docker result of the installation lists one container for each service.
     * Without a docker result, the services are not known, so it gives true.
     *
     * @param array<string, ?list<string>> $services the services by root dir, filled on demand
     */
    private function isService(Installation $installation, ?string $service, array &$services): bool
    {
        $rootDir = (string) $installation->getRootDir();
        if (!array_key_exists($rootDir, $services)) {
            $result = $this->detectionResultRepository->findOneBy(
                ['server' => $installation->getServer(), 'type' => DetectionType::DOCKER, 'rootDir' => $rootDir],
                ['lastContact' => 'DESC'],
            );
            try {
                $data = null === $result ? null : \json_decode($result->getData(), false, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                $data = null;
            }
            $names = array_map(static fn (object $item): string => (string) ($item->name ?? ''), (array) ($data->containers ?? []));
            $services[$rootDir] = [] === $names ? null : array_values($names);
        }

        return null === $services[$rootDir] || in_array($service, $services[$rootDir], true);
    }

    /**
     * The part of a dir below "/www/". Docker reports the dir that compose ran
     * in, which can be a symlink, e.g. /home/deploy/www for /data/www.
     */
    private static function dirKey(string $dir): string
    {
        $position = strrpos($dir, '/www/');

        return rtrim(false === $position ? $dir : substr($dir, $position + 5), '/');
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || '' === $value) {
            return null;
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\DateMalformedStringException) {
            return null;
        }
    }
}
