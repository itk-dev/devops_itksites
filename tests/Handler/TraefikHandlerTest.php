<?php

declare(strict_types=1);

namespace App\Tests\Handler;

use App\Entity\DetectionResult;
use App\Entity\Server;
use App\Entity\TraefikRouter;
use App\Message\ProcessDetectionResult;
use App\MessageHandler\ProcessDetectionResultHandler;
use App\Types\DetectionType;
use Doctrine\ORM\EntityManagerInterface;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Ulid;

class TraefikHandlerTest extends KernelTestCase
{
    use RefreshDatabaseTrait;

    private const string LABEL_DIR = '/data/www/label_probe/htdocs';
    private const string HOST_DIR = '/data/www/host_probe/htdocs';

    private EntityManagerInterface $entityManager;
    private string $serverId;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // A server without results of its own.
        $this->serverId = (string) $this->entityManager->getRepository(Server::class)->findOneBy(['name' => 'gpu-01.example.com'])->getId();

        $this->process(DetectionType::DIRECTORY, '/data/www', [self::LABEL_DIR, self::HOST_DIR], '1.0.0', new \DateTimeImmutable('-1 day'));
        $this->process(DetectionType::DOCKER, self::LABEL_DIR, $this->dockerData('label-probe.example.com', [
            'traefik.enable' => 'true',
            'traefik.http.routers.label-probe.rule' => 'Host(`label-probe.example.com`)',
            'traefik.http.routers.label-probe.entrypoints' => 'websecure',
            'traefik.http.services.label-probe-metrics.loadbalancer.server.port' => '9100',
        ]));
        $this->process(DetectionType::DOCKER, self::HOST_DIR, $this->dockerData('host-probe.example.com', []));
    }

    public function testLinksTheRoutersToTheSites(): void
    {
        $this->process(DetectionType::TRAEFIK, '/', ['routers' => [
            $this->router('label-probe@docker', ['label-probe.example.com'], ['websecure']),
            $this->router('label-probe-metrics@docker', ['metrics.example.com'], ['internal'], 'label-probe-metrics@docker'),
            $this->router('host-probe@docker', ['host-probe.example.com'], ['web']),
            $this->router('node-exporter@docker', ['gpu-01.example.com'], ['internal', 'web']),
        ]]);

        $this->assertSame([
            'host-probe' => [self::HOST_DIR, null, true],
            'label-probe' => [self::LABEL_DIR, 'phpfpm', true],
            'label-probe-metrics' => [self::LABEL_DIR, null, false],
            'node-exporter' => [null, null, true],
        ], $this->routers());
    }

    public function testReadsTheLabelsFromTheLatestDockerResultOfTheDir(): void
    {
        // The site of HOST_DIR comes from a result without labels. The new result is not processed yet.
        $this->persist(DetectionType::DOCKER, self::HOST_DIR, $this->dockerData('host-probe.example.com', [
            'traefik.http.routers.host-probe-idp.rule' => 'Host(`idp.host-probe.example.com`)',
        ]), '2.0.0', new \DateTimeImmutable('+1 minute'));

        $this->process(DetectionType::TRAEFIK, '/', ['routers' => [
            $this->router('host-probe-idp@docker', ['idp.host-probe.example.com'], ['websecure']),
        ]]);

        $this->assertSame(['host-probe-idp' => [self::HOST_DIR, 'phpfpm', true]], $this->routers());
    }

    public function testATraefikResultReplacesTheRoutersOfTheServer(): void
    {
        $this->process(DetectionType::TRAEFIK, '/', ['routers' => [$this->router('host-probe@docker', ['host-probe.example.com'], ['web'])]], '2.0.0', new \DateTimeImmutable('-1 hour'));
        $this->process(DetectionType::TRAEFIK, '/', ['routers' => [$this->router('label-probe@docker', ['label-probe.example.com'], ['websecure'])]]);

        $this->assertSame(['label-probe'], array_keys($this->routers()));
    }

    public function testADirResultKeepsTheTraefikResult(): void
    {
        $traefikResultId = $this->process(DetectionType::TRAEFIK, '/', ['routers' => [$this->router('host-probe@docker', ['host-probe.example.com'], ['web'])]]);

        // A new harvest of the dirs. The list is the same, so the order is changed to get a new hash.
        $this->process(DetectionType::DIRECTORY, '/data/www', [self::HOST_DIR, self::LABEL_DIR], '1.0.0');

        $this->entityManager->clear();
        $this->assertNotNull($this->entityManager->getRepository(DetectionResult::class)->find($traefikResultId));
        $this->assertSame(['host-probe'], array_keys($this->routers()));
    }

    public function testRecordsADockerResultThatCannotBeRead(): void
    {
        $dockerResultId = $this->persist(DetectionType::DOCKER, self::HOST_DIR, [], '2.0.0', new \DateTimeImmutable('+1 minute'));
        $this->entityManager->getRepository(DetectionResult::class)->find($dockerResultId)->setData('{');
        $this->entityManager->flush();

        $traefikResultId = $this->process(DetectionType::TRAEFIK, '/', ['routers' => [$this->router('host-probe@docker', ['host-probe.example.com'], ['web'])]]);

        $this->entityManager->clear();
        $this->assertSame(
            ['The docker result of "'.self::HOST_DIR.'" is not valid JSON, so its labels are not read'],
            $this->entityManager->getRepository(DetectionResult::class)->find($traefikResultId)->getProcessingErrors(),
        );
        // The host still links the router.
        $this->assertSame(['host-probe' => [self::HOST_DIR, null, true]], $this->routers());
    }

    public function testHarvester1TraefikResultsAreNotProcessed(): void
    {
        $this->process(DetectionType::TRAEFIK, '/', ['routers' => [$this->router('host-probe@docker', ['host-probe.example.com'], ['web'])]], '1.0.0');

        $this->assertSame([], $this->routers());
    }

    /**
     * @param list<string> $hosts
     * @param list<string> $entryPoints
     *
     * @return array<string, mixed>
     */
    private function router(string $name, array $hosts, array $entryPoints, ?string $service = null): array
    {
        return [
            'name' => $name,
            'provider' => 'docker',
            'rule' => 'Host(`'.$hosts[0].'`)',
            'hosts' => $hosts,
            'entryPoints' => $entryPoints,
            'middlewares' => [],
            'service' => $service ?? $name,
            'priority' => 0,
            'status' => 'enabled',
            'error' => [],
        ];
    }

    /**
     * @param array<string, string> $labels
     *
     * @return array<string, mixed>
     */
    private function dockerData(string $domain, array $labels): array
    {
        return [
            'domain' => $domain,
            'containers' => [
                ['name' => 'phpfpm', 'image' => 'itkdev/php8.4-fpm', 'version' => 'latest', 'ports' => [], 'source' => 'hub', 'state' => 'running', 'labels' => $labels, 'networks' => ['app'], 'imageId' => 'sha256:probe', 'repoDigests' => [], 'imageLabels' => []],
            ],
        ];
    }

    /**
     * @return array<string, array{?string, ?string, bool}> installation root dir, container and public, by router name
     */
    private function routers(): array
    {
        $this->entityManager->clear();
        $routers = [];
        foreach ($this->entityManager->getRepository(TraefikRouter::class)->findBy(['server' => $this->serverId], ['name' => 'ASC']) as $router) {
            $routers[$router->getName()] = [$router->getInstallation()?->getRootDir(), $router->getContainer(), $router->isPublic()];
        }

        return $routers;
    }

    /**
     * Persist a detection result and run it through the real processing flow.
     *
     * @param array<mixed> $data
     */
    private function process(string $type, string $rootDir, array $data, string $harvesterVersion = '2.0.0', ?\DateTimeImmutable $lastContact = null): string
    {
        $id = $this->persist($type, $rootDir, $data, $harvesterVersion, $lastContact);
        self::getContainer()->get(ProcessDetectionResultHandler::class)(new ProcessDetectionResult(new Ulid($id)));

        return $id;
    }

    /**
     * Persist a detection result without processing it.
     *
     * @param array<mixed> $data
     */
    private function persist(string $type, string $rootDir, array $data, string $harvesterVersion = '2.0.0', ?\DateTimeImmutable $lastContact = null): string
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

        return (string) $detectionResult->getId();
    }
}
