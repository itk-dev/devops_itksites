<?php

declare(strict_types=1);

namespace App\Tests\Handler;

use App\Entity\DetectionResult;
use App\Entity\Installation;
use App\Entity\Server;
use App\Entity\Site;
use App\Handler\ComposerHandler;
use App\Handler\DetectionResultHandlerInterface;
use App\Handler\DockerImageHandler;
use App\Handler\DrupalHandler;
use App\Handler\PhpHandler;
use App\Handler\SymfonyHandler;
use App\Types\DetectionType;
use App\Types\FrameworkTypes;
use App\Types\SiteType;
use Doctrine\ORM\EntityManagerInterface;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The 2.x results, in the form that harvester 2.0.0 sends: one entry for each
 * container of the site.
 */
class HarvesterVersion2HandlersTest extends KernelTestCase
{
    use RefreshDatabaseTrait;

    private const string ROOT_DIR = '/data/www/harvester2_probe/htdocs';

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testComposerSetsVersionPackagesAndAdvisories(): void
    {
        $result = $this->handle(ComposerHandler::class, DetectionType::COMPOSER, ['containers' => [
            $this->composerContainer('phpfpm', '2.11.1', [$this->package('probe-vendor/probe', '5.10.0')]),
        ]]);

        $installation = $this->installation();
        $this->assertSame('2.11.1', $installation->getComposerVersion());
        $this->assertSame(['probe-vendor/probe:5.10.0'], $this->packages($installation));
        $this->assertSame(['PKSA-probe-0001'], array_map(
            static fn ($advisory): ?string => $advisory->getAdvisoryId(),
            $installation->getPackageVersions()->first()->getAdvisories()->toArray(),
        ));
        $this->assertSame([], $result->getProcessingErrors());
    }

    /**
     * "composer outdated" failed on the server. The packages of the last good
     * result must stay.
     */
    public function testComposerKeepsThePackagesWhenTheListIsUnknown(): void
    {
        $this->handle(ComposerHandler::class, DetectionType::COMPOSER, ['containers' => [
            $this->composerContainer('phpfpm', '2.11.1', [$this->package('probe-vendor/probe', '5.10.0')]),
        ]]);
        $result = $this->handle(ComposerHandler::class, DetectionType::COMPOSER, ['containers' => [
            ['name' => 'phpfpm', 'version' => '2.11.3', 'outdated' => 'unknown', 'audit' => ['advisories' => []]],
        ]]);

        $installation = $this->installation();
        $this->assertSame('2.11.3', $installation->getComposerVersion());
        $this->assertSame(['probe-vendor/probe:5.10.0'], $this->packages($installation));
        $this->assertSame(['The result has no package list, so the packages did not change'], $result->getProcessingErrors());
    }

    /**
     * The handlers read the phpfpm container, also when it is not the first.
     */
    public function testComposerReadsThePhpfpmContainer(): void
    {
        $this->handle(ComposerHandler::class, DetectionType::COMPOSER, ['containers' => [
            $this->composerContainer('supervisor', '2.10.0', [$this->package('probe-vendor/probe', '1.0.0')]),
            $this->composerContainer('phpfpm', '2.11.1', [$this->package('probe-vendor/probe', '5.10.0')]),
        ]]);

        $this->assertSame('2.11.1', $this->installation()->getComposerVersion());
    }

    public function testDrupalSetsModulesAndCoreVersion(): void
    {
        $this->handle(DrupalHandler::class, DetectionType::DRUPAL, ['containers' => [[
            'name' => 'phpfpm',
            'modules' => [
                'node' => ['package' => 'Core', 'project' => '', 'display_name' => 'Node (node)', 'name' => 'node', 'type' => 'module', 'path' => 'core/modules/node', 'status' => 'Enabled', 'version' => '11.4.14'],
                'probe_module' => ['package' => 'Probe', 'project' => 'probe_module', 'display_name' => 'Probe (probe_module)', 'name' => 'probe_module', 'type' => 'module', 'path' => 'modules/contrib/probe_module', 'status' => 'Disabled', 'version' => '2.1.0'],
            ],
        ]]]);

        $installation = $this->installation();
        $this->assertSame(FrameworkTypes::DRUPAL, $installation->getType());
        $this->assertSame('11.4.14', $installation->getFrameworkVersion());
        $this->assertCount(2, $installation->getModuleVersions());
    }

    public function testSymfonySetsVersionAndLts(): void
    {
        $this->handle(SymfonyHandler::class, DetectionType::SYMFONY, ['containers' => [[
            'name' => 'phpfpm',
            'about' => [
                'Symfony' => ['Version' => 'v7.4.24', 'Long-Term Support' => 'Yes'],
                'Kernel' => ['Type' => 'Probe\\Kernel', 'Environment' => 'prod', 'Debug' => 'false', 'Charset' => 'UTF-8'],
                'PHP' => ['Version' => '8.4.28', 'Architecture' => '64 bits'],
            ],
        ]]]);

        $installation = $this->installation();
        $this->assertSame(FrameworkTypes::SYMFONY, $installation->getType());
        $this->assertSame('v7.4.24', $installation->getFrameworkVersion());
        $this->assertTrue($installation->isLts());
    }

    public function testPhpPrefersTheFpmVersion(): void
    {
        $this->handle(PhpHandler::class, DetectionType::PHP, ['containers' => [[
            'name' => 'phpfpm',
            'cli' => ['version' => '8.5.12', 'extensions' => ['Core' => '8.5.12'], 'ini' => []],
            'fpm' => ['binary' => 'php-fpm', 'version' => '8.5.13', 'ini' => []],
        ]]]);

        $this->assertSame('8.5.13', $this->installation()->getPhpVersion());
    }

    /**
     * The 2.x docker result has no packages, audit, drupal or symfony keys.
     */
    public function testDockerSetsTheSiteFromTheContainers(): void
    {
        $this->handle(DockerImageHandler::class, DetectionType::DOCKER, [
            'domain' => 'harvester2-probe.example.com',
            'containers' => [
                ['name' => 'phpfpm', 'image' => 'itkdev/php8.4-fpm', 'version' => 'latest', 'ports' => [], 'source' => 'hub', 'state' => 'running', 'labels' => [], 'networks' => ['app'], 'imageId' => 'sha256:probe', 'repoDigests' => [], 'imageLabels' => []],
                ['name' => 'nginx', 'image' => 'nginxinc/nginx-unprivileged', 'version' => 'alpine', 'ports' => [], 'source' => 'hub', 'state' => 'running', 'labels' => [], 'networks' => ['app'], 'imageId' => 'sha256:probe', 'repoDigests' => [], 'imageLabels' => []],
            ],
        ], '2.0.0');

        $site = $this->entityManager->getRepository(Site::class)->findOneBy(['rootDir' => self::ROOT_DIR]);
        $this->assertNotNull($site);
        $this->assertSame(SiteType::DOCKER, $site->getType());
        $this->assertSame('8.4', $site->getPhpVersion());
        $this->assertSame(['harvester2-probe.example.com'], array_map(
            static fn ($domain): string => $domain->getAddress(),
            $site->getDomains()->toArray(),
        ));
    }

    /**
     * A result that cannot be read is recorded on the result. It does not
     * stop the message.
     */
    public function testInvalidDataIsRecorded(): void
    {
        $result = $this->handle(PhpHandler::class, DetectionType::PHP, null);

        $this->assertSame(['The data is not valid JSON'], $result->getProcessingErrors());
    }

    /**
     * @param class-string<DetectionResultHandlerInterface> $handler
     * @param array<string, mixed>|null                     $data    null for data that is not JSON
     */
    private function handle(string $handler, string $type, ?array $data, string $harvesterVersion = '2.0.0'): DetectionResult
    {
        $detectionResult = new DetectionResult();
        $detectionResult->setType($type);
        $detectionResult->setHarvesterVersion($harvesterVersion);
        $detectionResult->setRootDir(self::ROOT_DIR);
        $detectionResult->setServer($this->entityManager->getRepository(Server::class)->findOneBy([]));
        $detectionResult->setData(null === $data ? '{"containers": [' : json_encode($data, JSON_THROW_ON_ERROR));
        $detectionResult->generateHash();
        $detectionResult->setLastContact();
        $this->entityManager->persist($detectionResult);
        $this->entityManager->flush();

        $handlerService = self::getContainer()->get($handler);
        $this->assertTrue($handlerService->supports($detectionResult));
        $handlerService->handleResult($detectionResult);
        $this->entityManager->flush();

        return $detectionResult;
    }

    private function installation(): Installation
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(Installation::class)->findOneBy(['rootDir' => self::ROOT_DIR]);
    }

    /**
     * @return list<string>
     */
    private function packages(Installation $installation): array
    {
        return array_values(array_map(
            static fn ($packageVersion): string => $packageVersion->getPackage()->getVendor().'/'.$packageVersion->getPackage()->getName().':'.$packageVersion->getVersion(),
            $installation->getPackageVersions()->toArray(),
        ));
    }

    /**
     * @param list<array<string, mixed>> $installed
     *
     * @return array<string, mixed>
     */
    private function composerContainer(string $name, string $version, array $installed): array
    {
        return [
            'name' => $name,
            'version' => $version,
            'outdated' => ['installed' => $installed],
            'audit' => [
                'advisories' => ['probe-vendor/probe' => [[
                    'advisoryId' => 'PKSA-probe-0001',
                    'packageName' => 'probe-vendor/probe',
                    'affectedVersions' => '>=5.0.0,<5.11.2',
                    'title' => 'Probe advisory',
                    'cve' => null,
                    'link' => 'https://example.com/advisory',
                    'reportedAt' => '2026-12-15T07:49:04+00:00',
                    'sources' => [['name' => 'FriendsOfPHP/security-advisories', 'remoteId' => 'probe']],
                    'severity' => 'medium',
                ]]],
                'abandoned' => [],
                'filter' => [],
                'cooldown' => [],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function package(string $name, string $version): array
    {
        return [
            'name' => $name,
            'direct-dependency' => true,
            'homepage' => null,
            'source' => 'https://github.com/'.$name,
            'version' => $version,
            'release-age' => '3 months old',
            'release-date' => '2026-09-06T14:11:38+00:00',
            'latest' => $version,
            'latest-release-date' => '2026-09-06T14:11:38+00:00',
            'latest-status' => 'up-to-date',
            'description' => 'Probe package',
            'abandoned' => false,
        ];
    }
}
