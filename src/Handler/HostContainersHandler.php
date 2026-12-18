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
 *  2. Ghost: the dir of the compose project is gone from the host.
 *  3. Old release: the container runs from <site>/releases/<version>, and the
 *     latest docker result of the installation shows that its htdocs links to
 *     another release. Only from harvester 2.2.0, which sends rootDirRealPath.
 *  4. Leftover: the dir now runs as another compose project. The latest docker
 *     result of the installation names the project of the dir. Before harvester
 *     2.1.0 it does not, and the project with the newest container counts.
 *  5. Orphan: the latest docker result of the installation does not list the
 *     service of the container. Only from harvester 2.1.0, whose docker result
 *     lists the services of all profiles.
 *  6. No installation: no installation has the dir of the compose project,
 *     and it is not a service of the host (HostContainer::HOST_SERVICES).
 *  7. Unmanaged: the container has no compose labels.
 *  8. Untagged image: the image has no tag.
 */
readonly class HostContainersHandler implements DetectionResultHandlerInterface
{
    /**
     * A container that restarted this many times is in a restart loop.
     * ponytail: a fixed count, not a rate; compare with the previous result if old counts give false alarms.
     */
    public const int RESTART_LOOP = 10;

    /**
     * The dir key of a release of a site: <site>/releases/<version>.
     */
    private const string RELEASE_DIR = '#^([^/]+)/releases/[^/]+$#';

    /**
     * The sites are below this dir, e.g. /data/www or /home/deploy/www.
     */
    private const string SITES_DIR = '/www/';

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
            $dir = self::dir($item->compose ?? null);
            if (null !== $dir) {
                $key = self::dirKey($dir);
                $project = (string) ($item->compose->project ?? '');
                $newest[$key][$project] = max($newest[$key][$project] ?? '', (string) ($item->createdAt ?? ''));
            }
        }

        /** @var array<string, array{project: ?string, services: ?list<string>, release: ?string}> $composeFiles by root dir */
        $composeFiles = [];

        $this->hostContainerRepository->deleteByServer($server);

        foreach ($data->containers as $item) {
            $compose = $item->compose ?? null;
            $dir = self::dir($compose);
            $project = isset($compose->project) ? (string) $compose->project : null;
            $installation = null !== $dir ? self::installationFor($dir, $installations) : null;
            $composeFile = null !== $installation ? $this->composeFile($installation, $composeFiles) : ['project' => null, 'services' => null, 'release' => null];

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
                ->setWorkingDir(isset($compose->workingDir) ? (string) $compose->workingDir : null);

            $container->setFinding(match (true) {
                $container->getRestartCount() >= self::RESTART_LOOP => HostContainer::RESTART_LOOP,
                null !== $compose && false === ($compose->workingDirExists ?? true) => HostContainer::GHOST,
                null === $dir || null === $project => HostContainer::UNMANAGED,
                null !== $composeFile['release'] && 1 === preg_match(self::RELEASE_DIR, self::dirKey($dir)) && self::dirKey($dir) !== $composeFile['release'] => HostContainer::OLD_RELEASE,
                null !== $composeFile['project']
                    ? $project !== $composeFile['project']
                    : max($newest[self::dirKey($dir)]) > $newest[self::dirKey($dir)][$project] => HostContainer::LEFTOVER,
                null !== $composeFile['services'] && !in_array($container->getComposeService(), $composeFile['services'], true) => HostContainer::ORPHAN,
                null === $installation && !$container->isHostService() => HostContainer::NO_INSTALLATION,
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
     * The project and the services of the compose file of the installation,
     * and the dir key of the real path of the installation (the current release),
     * from its latest docker result. Each is null when it is not known: without
     * a docker result, before harvester 2.1.0, or when compose could not read the
     * file ("unknown" project, no services).
     *
     * @param array<string, array{project: ?string, services: ?list<string>, release: ?string}> $composeFiles by root dir, filled on demand
     *
     * @return array{project: ?string, services: ?list<string>, release: ?string}
     */
    private function composeFile(Installation $installation, array &$composeFiles): array
    {
        $rootDir = (string) $installation->getRootDir();
        if (!array_key_exists($rootDir, $composeFiles)) {
            $result = $this->detectionResultRepository->findOneBy(
                ['server' => $installation->getServer(), 'type' => DetectionType::DOCKER, 'rootDir' => $rootDir],
                ['lastContact' => 'DESC'],
            );
            try {
                $data = null === $result ? null : \json_decode($result->getData(), false, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                $data = null;
            }

            $project = is_string($data->project ?? null) && 'unknown' !== $data->project ? $data->project : null;
            $services = array_values(array_map(static fn (object $item): string => (string) ($item->name ?? ''), (array) ($data->containers ?? [])));
            $composeFiles[$rootDir] = [
                'project' => $project,
                'services' => null === $project || [] === $services ? null : $services,
                'release' => is_string($data->rootDirRealPath ?? null) ? self::dirKey($data->rootDirRealPath) : null,
            ];
        }

        return $composeFiles[$rootDir];
    }

    /**
     * The installation in the dir of a compose project:
     *
     *  1. The installation with the same dir.
     *  2. For a site that deploys releases, compose runs in
     *     <site>/releases/<version>. Its installation is <site>/htdocs, a
     *     symlink to the current release, or <site>.
     *  3. The installation with the nearest dir above, e.g. <site>/htdocs for
     *     a site that runs a compose project in <site>/htdocs/grafana.
     *
     * @param array<string, Installation> $installations by dir key
     */
    private static function installationFor(string $dir, array $installations): ?Installation
    {
        $key = self::dirKey($dir);
        if (isset($installations[$key])) {
            return $installations[$key];
        }

        if (1 === preg_match(self::RELEASE_DIR, $key, $matches)) {
            return $installations[$matches[1].'/htdocs'] ?? $installations[$matches[1]] ?? null;
        }

        for ($parent = dirname($key); '.' !== $parent && '/' !== $parent; $parent = dirname($parent)) {
            if (isset($installations[$parent])) {
                return $installations[$parent];
            }
        }

        return null;
    }

    /**
     * The dir of a compose project, with the symlinks resolved when the host
     * could resolve them.
     */
    private static function dir(?object $compose): ?string
    {
        $dir = $compose->workingDirRealPath ?? $compose->workingDir ?? null;

        return null === $dir ? null : (string) $dir;
    }

    /**
     * The part of a dir below "/www/". The dir of an installation and the dir of
     * a compose project can differ by a symlink, e.g. /home/deploy/www and /data/www.
     */
    private static function dirKey(string $dir): string
    {
        $position = strrpos($dir, self::SITES_DIR);

        return rtrim(false === $position ? $dir : substr($dir, $position + strlen(self::SITES_DIR)), '/');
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
