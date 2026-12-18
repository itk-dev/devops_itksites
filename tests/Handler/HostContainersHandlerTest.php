<?php

declare(strict_types=1);

namespace App\Tests\Handler;

use App\Entity\DetectionResult;
use App\Entity\HostContainer;
use App\Entity\Server;
use App\Message\ProcessDetectionResult;
use App\MessageHandler\ProcessDetectionResultHandler;
use App\Types\DetectionType;
use Doctrine\ORM\EntityManagerInterface;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Ulid;

class HostContainersHandlerTest extends KernelTestCase
{
    use RefreshDatabaseTrait;

    private const string SITE_DIR = '/data/www/probe_example_com/htdocs';
    // Docker reports the dir that compose ran in, here by a symlink to /data/www.
    private const string DOCKER_DIR = '/home/deploy/www/probe_example_com/htdocs';

    private EntityManagerInterface $entityManager;
    private string $serverId;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // A server without results of its own.
        $this->serverId = (string) $this->entityManager->getRepository(Server::class)->findOneBy(['name' => 'gpu-01.example.com'])->getId();

        $this->process(DetectionType::DIRECTORY, '/data/www', [self::SITE_DIR], '1.0.0', new \DateTimeImmutable('-1 day'));
    }

    public function testGivesEachContainerItsMostSevereFinding(): void
    {
        $this->process(DetectionType::CONTAINERS, '/', ['containers' => [
            $this->container('probe-stg-phpfpm-1', 'probe-stg', self::DOCKER_DIR, '2026-12-17T15:29:56Z'),
            $this->container('probe-stg-worker-1', 'probe-stg', self::DOCKER_DIR, '2026-12-17T15:29:56Z', restartCount: 4211),
            $this->container('probe-stg-cron-1', 'probe-stg', self::DOCKER_DIR, '2026-12-17T15:29:56Z', imageTags: []),
            // An older project in the same dir, with no restarts of its own.
            $this->container('probe-supervisor-1', 'probe', self::DOCKER_DIR, '2026-09-30T21:53:31Z'),
            $this->container('gone-phpfpm-1', 'gone', '/data/www/gone/htdocs', '2026-01-01T00:00:00Z'),
            $this->container('adhoc', null, null, '2026-01-01T00:00:00Z'),
            // A service of the host, and an unknown service in its project.
            $this->container('traefik', 'traefik', '/data/traefik', '2026-01-01T00:00:00Z', service: 'traefik'),
            $this->container('nvidia_smi_exporter', 'gpu-exporter', '/data/gpu-exporter', '2026-01-01T00:00:00Z', service: 'gpu-exporter'),
            $this->container('traefik-miner-1', 'traefik', '/data/traefik', '2026-01-01T00:00:00Z', service: 'miner'),
            // An unknown project outside the dir of the sites.
            $this->container('rogue-app-1', 'rogue', '/data/rogue', '2026-01-01T00:00:00Z'),
        ]]);

        $this->assertSame([
            'adhoc' => [HostContainer::UNMANAGED, null],
            'gone-phpfpm-1' => [HostContainer::NO_INSTALLATION, null],
            'nvidia_smi_exporter' => [null, null],
            'probe-stg-cron-1' => [HostContainer::UNTAGGED_IMAGE, self::SITE_DIR],
            'probe-stg-phpfpm-1' => [null, self::SITE_DIR],
            'probe-stg-worker-1' => [HostContainer::RESTART_LOOP, self::SITE_DIR],
            'probe-supervisor-1' => [HostContainer::LEFTOVER, self::SITE_DIR],
            'rogue-app-1' => [HostContainer::NO_INSTALLATION, null],
            'traefik' => [null, null],
            'traefik-miner-1' => [HostContainer::NO_INSTALLATION, null],
        ], $this->containers());
    }

    /**
     * The docker result names the project of the dir and lists its services, so
     * the newer containers of the old project and the worker of a removed
     * service are found.
     */
    public function testUsesTheProjectAndTheServicesOfTheDockerResult(): void
    {
        $this->process(DetectionType::DOCKER, self::SITE_DIR, $this->dockerData('probe-stg'));
        $this->process(DetectionType::CONTAINERS, '/', ['containers' => [
            $this->container('probe-phpfpm-1', 'probe', self::DOCKER_DIR, '2026-12-18T08:00:00Z'),
            $this->container('probe-stg-phpfpm-1', 'probe-stg', self::DOCKER_DIR, '2026-12-17T15:29:56Z'),
            $this->container('probe-stg-worker-1', 'probe-stg', self::DOCKER_DIR, '2026-12-17T15:29:56Z', service: 'worker'),
        ]]);

        $this->assertSame([
            'probe-phpfpm-1' => [HostContainer::LEFTOVER, self::SITE_DIR],
            'probe-stg-phpfpm-1' => [null, self::SITE_DIR],
            'probe-stg-worker-1' => [HostContainer::ORPHAN, self::SITE_DIR],
        ], $this->containers());
    }

    /**
     * Before harvester 2.1.0, the docker result has no project and lists only
     * the services of the active profiles, so a service is not an orphan.
     */
    public function testFindsNoOrphansWithAnOlderDockerResult(): void
    {
        $this->process(DetectionType::DOCKER, self::SITE_DIR, $this->dockerData(null));
        $this->process(DetectionType::CONTAINERS, '/', ['containers' => [
            $this->container('probe-stg-worker-1', 'probe-stg', self::DOCKER_DIR, '2026-12-17T15:29:56Z', service: 'worker'),
        ]]);

        $this->assertSame(['probe-stg-worker-1' => [null, self::SITE_DIR]], $this->containers());
    }

    /**
     * A site that deploys releases runs compose in the dir of the release. Its
     * installation is htdocs, a symlink to the current release.
     */
    public function testLinksTheContainersOfAReleaseToTheInstallation(): void
    {
        $this->process(DetectionType::CONTAINERS, '/', ['containers' => [
            $this->container('probe-phpfpm-1', 'probe', '/data/www/probe_example_com/releases/1.4.0', '2026-12-17T15:29:56Z'),
            // A project in a dir below the installation belongs to it.
            $this->container('probe-grafana-1', 'probe-grafana', '/data/www/probe_example_com/htdocs/grafana', '2026-12-17T15:29:56Z'),
            // Another dir in the site is not the installation.
            $this->container('probe-tool-1', 'probe-tool', '/data/www/probe_example_com/tools', '2026-12-17T15:29:56Z'),
        ]]);

        $this->assertSame([
            'probe-grafana-1' => [null, self::SITE_DIR],
            'probe-phpfpm-1' => [null, self::SITE_DIR],
            'probe-tool-1' => [HostContainer::NO_INSTALLATION, null],
        ], $this->containers());
    }

    /**
     * The htdocs of the site links to release 1.4.0, so a container of 1.3.0
     * is from an old release. Before harvester 2.1.0, the current release is
     * not known.
     */
    #[DataProvider('provideOldRelease')]
    public function testFindsTheContainersOfAnOldRelease(?string $rootDirRealPath, ?string $expected): void
    {
        $this->process(DetectionType::DOCKER, self::SITE_DIR, $this->dockerData('probe', $rootDirRealPath));
        $this->process(DetectionType::CONTAINERS, '/', ['containers' => [
            $this->container('probe-phpfpm-1', 'probe', '/data/www/probe_example_com/releases/1.4.0', '2026-12-17T15:29:56Z'),
            $this->container('probe-old-phpfpm-1', 'probe', '/data/www/probe_example_com/releases/1.3.0', '2026-12-10T15:29:56Z'),
        ]]);

        $this->assertSame([
            'probe-old-phpfpm-1' => [$expected, self::SITE_DIR],
            'probe-phpfpm-1' => [null, self::SITE_DIR],
        ], $this->containers());
    }

    /**
     * @return iterable<string, array{?string, ?string}>
     */
    public static function provideOldRelease(): iterable
    {
        yield 'current release known' => ['/data/www/probe_example_com/releases/1.4.0', HostContainer::OLD_RELEASE];
        yield 'current release not known' => [null, null];
    }

    public function testFindsTheProjectsWhoseDirIsGone(): void
    {
        $this->process(DetectionType::CONTAINERS, '/', ['containers' => [
            $this->container('removed-phpfpm-1', 'removed', '/data/www/removed/htdocs', '2026-01-01T00:00:00Z', dirExists: false),
        ]]);

        $this->assertSame(['removed-phpfpm-1' => [HostContainer::GHOST, null]], $this->containers());
    }

    public function testReplacesTheContainersOfTheServer(): void
    {
        $this->process(DetectionType::CONTAINERS, '/', ['containers' => [
            $this->container('probe-supervisor-1', 'probe', self::DOCKER_DIR, '2026-09-30T21:53:31Z'),
        ]]);
        $this->process(DetectionType::CONTAINERS, '/', ['containers' => []]);

        $this->assertSame([], $this->containers());
    }

    public function testRecordsAResultWithoutContainers(): void
    {
        $id = $this->process(DetectionType::CONTAINERS, '/', ['routers' => []]);

        $this->entityManager->clear();
        $this->assertSame(['The data has no containers'], $this->entityManager->find(DetectionResult::class, new Ulid($id))->getProcessingErrors());
    }

    /**
     * @param list<string> $imageTags
     *
     * @return array<string, mixed>
     */
    private function container(string $name, ?string $project, ?string $dir, string $createdAt, int $restartCount = 0, array $imageTags = ['itkdev/php8.5-fpm:alpine'], string $service = 'phpfpm', bool $dirExists = true): array
    {
        return [
            'id' => hash('sha256', $name),
            'name' => $name,
            'image' => 'itkdev/php8.5-fpm:alpine',
            'imageId' => 'sha256:probe',
            'imageTags' => $imageTags,
            'state' => 'running',
            'exitCode' => 0,
            'restartCount' => $restartCount,
            'restartPolicy' => 'unless-stopped',
            'createdAt' => $createdAt,
            'startedAt' => $createdAt,
            'finishedAt' => null,
            'compose' => null === $project ? null : [
                'project' => $project,
                'service' => $service,
                'workingDir' => $dir,
                'workingDirExists' => $dirExists,
                // The host resolves the symlink in DOCKER_DIR to the dir of the installation.
                'workingDirRealPath' => $dirExists && null !== $dir ? str_replace('/home/deploy/www/', '/data/www/', $dir) : null,
                'configFiles' => [$dir.'/docker-compose.yml'],
            ],
        ];
    }

    /**
     * A docker result with the phpfpm service. Harvester 2.1.0 adds the project
     * and the profiles of each service.
     *
     * @return array<string, mixed>
     */
    private function dockerData(?string $project, ?string $rootDirRealPath = null): array
    {
        $service = ['name' => 'phpfpm', 'image' => 'itkdev/php8.5-fpm', 'version' => 'alpine', 'ports' => [], 'source' => 'hub', 'state' => 'running', 'labels' => [], 'networks' => ['app'], 'imageId' => 'sha256:probe', 'repoDigests' => [], 'imageLabels' => []];

        return null === $project
            ? ['domain' => 'probe.example.com', 'containers' => [$service]]
            : ['domain' => 'probe.example.com', 'project' => $project, ...(null === $rootDirRealPath ? [] : ['rootDirRealPath' => $rootDirRealPath]), 'containers' => [[...$service, 'profiles' => []]]];
    }

    /**
     * @return array<string, array{?string, ?string}> finding and installation root dir, by container name
     */
    private function containers(): array
    {
        $this->entityManager->clear();
        $containers = [];
        foreach ($this->entityManager->getRepository(HostContainer::class)->findBy(['server' => $this->serverId], ['name' => 'ASC']) as $container) {
            $containers[$container->getName()] = [$container->getFinding(), $container->getInstallation()?->getRootDir()];
        }

        return $containers;
    }

    /**
     * @param array<mixed> $data
     */
    private function process(string $type, string $rootDir, array $data, string $harvesterVersion = '2.0.0', ?\DateTimeImmutable $lastContact = null): string
    {
        $server = $this->entityManager->getRepository(Server::class)->find($this->serverId);

        $detectionResult = new DetectionResult();
        $detectionResult->setType($type);
        $detectionResult->setRootDir($rootDir);
        $detectionResult->setServer($server);
        $detectionResult->setHarvesterVersion($harvesterVersion);
        $detectionResult->setData(json_encode($data, JSON_THROW_ON_ERROR));
        $detectionResult->generateHash();
        $detectionResult->setLastContact($lastContact);
        $this->entityManager->persist($detectionResult);
        $this->entityManager->flush();

        $id = (string) $detectionResult->getId();
        self::getContainer()->get(ProcessDetectionResultHandler::class)(new ProcessDetectionResult(new Ulid($id)));

        return $id;
    }
}
