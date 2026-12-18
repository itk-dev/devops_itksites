<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Controller\Admin\AdvisoryCrudController;
use App\Controller\Admin\DetectionResultCrudController;
use App\Controller\Admin\DockerImageCrudController;
use App\Controller\Admin\DockerImageTagCrudController;
use App\Controller\Admin\DomainCrudController;
use App\Controller\Admin\GitRepoCrudController;
use App\Controller\Admin\GitTagCrudController;
use App\Controller\Admin\HostContainerCrudController;
use App\Controller\Admin\InstallationCrudController;
use App\Controller\Admin\ModuleCrudController;
use App\Controller\Admin\ModuleVersionCrudController;
use App\Controller\Admin\OIDCCrudController;
use App\Controller\Admin\PackageCrudController;
use App\Controller\Admin\PackageVersionCrudController;
use App\Controller\Admin\ServerCrudController;
use App\Controller\Admin\ServiceCertificateCrudController;
use App\Controller\Admin\SiteCrudController;
use App\Entity\Advisory;
use App\Entity\DetectionResult;
use App\Entity\Domain;
use App\Entity\Installation;
use App\Entity\Module;
use App\Entity\ModuleVersion;
use App\Entity\Package;
use App\Entity\PackageVersion;
use App\Entity\Server;
use App\Entity\Site;
use App\Entity\User;
use App\Service\DockerImageTagFactory;
use Doctrine\Persistence\ObjectManager;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

class AdminSmokeTest extends WebTestCase
{
    use RefreshDatabaseTrait;

    #[DataProvider('crudControllerProvider')]
    public function testCrudIndexPageLoads(string $controllerClass): void
    {
        $client = static::createClient();

        $user = static::getContainer()->get('doctrine')->getManager()
            ->getRepository(User::class)->findOneBy([]);
        $client->loginUser($user);

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController($controllerClass)
            ->setAction(Crud::PAGE_INDEX)
            ->generateUrl();

        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
    }

    /**
     * The detail page of each CRUD controller renders its tabs and panels.
     */
    #[DataProvider('crudControllerProvider')]
    public function testCrudDetailPageLoads(string $controllerClass): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $client->loginUser($entityManager->getRepository(User::class)->findOneBy([]));

        $entity = $entityManager->getRepository($controllerClass::getEntityFqcn())->findOneBy([]);
        $this->assertNotNull($entity, 'The fixtures have no '.$controllerClass::getEntityFqcn());

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController($controllerClass)
            ->setAction(Crud::PAGE_DETAIL)
            ->setEntityId($entity->getId())
            ->generateUrl();

        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
    }

    /**
     * The items that need action show on top of the detail page, and the badge of a tab counts them.
     */
    public function testServerDetailShowsTheItemsThatNeedAction(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $client->loginUser($entityManager->getRepository(User::class)->findOneBy([]));

        $server = $entityManager->getRepository(Server::class)->findOneBy(['name' => 'web-prod-01.example.com']);
        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController(ServerCrudController::class)
            ->setAction(Crud::PAGE_DETAIL)
            ->setEntityId($server->getId())
            ->generateUrl();

        $crawler = $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.alert-warning', 'Containers that need action');
        $this->assertSelectorExists('.tab-pane.active .form-fieldset');
        $this->assertSame(
            ['Containers'],
            $crawler->filter('.nav-tabs .tab-nav-item-badge')->each(static fn (Crawler $badge): string => trim($badge->closest('a')->text(null, false), " \n0123456789")),
        );
    }

    public function testDashboardLoads(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get('doctrine')->getManager()->getRepository(User::class)->findOneBy([]));

        $client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('.form-fieldset-title-content', 'Repositories to upgrade');
    }

    /**
     * The deprecated CRUD controllers are gone from the admin menu but still
     * routed, so the only way in is a bookmark or an old link. Each page says
     * so; without the warning it looks like a maintained part of the admin.
     */
    #[DataProvider('deprecatedCrudControllerProvider')]
    public function testDeprecatedCrudIndexPageWarns(string $controllerClass): void
    {
        $client = static::createClient();

        $user = static::getContainer()->get('doctrine')->getManager()
            ->getRepository(User::class)->findOneBy([]);
        $client->loginUser($user);

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController($controllerClass)
            ->setAction(Crud::PAGE_INDEX)
            ->generateUrl();

        $crawler = $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('#flash-messages .alert-title', 'Deprecated');
        $this->assertStringContainsString(
            'deprecated and no longer maintained here',
            $crawler->filter('#flash-messages')->text()
        );
    }

    public function testMaintainedCrudIndexPageDoesNotWarn(): void
    {
        $client = static::createClient();

        $user = static::getContainer()->get('doctrine')->getManager()
            ->getRepository(User::class)->findOneBy([]);
        $client->loginUser($user);

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController(ServerCrudController::class)
            ->setAction(Crud::PAGE_INDEX)
            ->generateUrl();

        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('#flash-messages');
    }

    /**
     * A module reads its advisories through the linked Composer package, so
     * the count, its sort and the detail table have to render through it.
     */
    #[DataProvider('moduleCrudControllerProvider')]
    public function testModuleAdvisoriesRender(string $controllerClass, string $sortProperty, int $entityIndex): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $client->loginUser($entityManager->getRepository(User::class)->findOneBy([]));
        $entities = $this->createModuleWithAdvisory($entityManager);
        $linkedId = (string) $entities[$entityIndex]->getId();
        // A reboot between requests drops the rows created above.
        $client->disableReboot();

        foreach (['DESC', 'ASC'] as $direction) {
            $url = static::getContainer()->get(AdminUrlGenerator::class)
                ->setController($controllerClass)
                ->setAction(Crud::PAGE_INDEX)
                ->set('sort', [$sortProperty => $direction])
                ->generateUrl();

            $crawler = $client->request('GET', $url);

            $this->assertResponseIsSuccessful();
            // A row without advisories has no badge.
            $counts = $crawler->filter('tbody tr[data-id]')->each(
                static fn (Crawler $row): int => $row->filter('.badge-danger')->count() > 0 ? (int) $row->filter('.badge-danger')->text() : 0
            );
            $sorted = $counts;
            'DESC' === $direction ? rsort($sorted) : sort($sorted);
            $this->assertSame($sorted, $counts, $direction);
        }
        $this->assertSelectorTextContains('tr[data-id="'.$linkedId.'"] .badge-danger', '1');

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController($controllerClass)
            ->setAction(Crud::PAGE_DETAIL)
            ->setEntityId($linkedId)
            ->generateUrl();

        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('td', 'Module smoke advisory');
        $this->assertAnySelectorTextContains('a', 'drupal/smoke_probe');
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function moduleCrudControllerProvider(): iterable
    {
        yield 'Module' => [ModuleCrudController::class, 'composerPackage.advisoryCount', 0];
        yield 'ModuleVersion' => [ModuleVersionCrudController::class, 'composerPackageVersion.advisoryCount', 1];
    }

    #[DataProvider('packageCrudControllerProvider')]
    public function testPackageDetailShowsLinkedModules(string $controllerClass, int $entityIndex, int $linkedIndex): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $client->loginUser($entityManager->getRepository(User::class)->findOneBy([]));
        $entities = $this->createModuleWithAdvisory($entityManager);

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController($controllerClass)
            ->setAction(Crud::PAGE_DETAIL)
            ->setEntityId($entities[$entityIndex]->getId())
            ->generateUrl();

        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href*="'.$entities[$linkedIndex]->getId().'"]');
    }

    /**
     * @return iterable<string, array{string, int, int}>
     */
    public static function packageCrudControllerProvider(): iterable
    {
        yield 'Package' => [PackageCrudController::class, 2, 0];
        yield 'PackageVersion' => [PackageVersionCrudController::class, 3, 1];
    }

    public function testDetectionResultDetailShowsErrorMessageInFull(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $client->loginUser($entityManager->getRepository(User::class)->findOneBy([]));

        $result = $entityManager->getRepository(DetectionResult::class)->findOneBy([]);
        $message = "In CooldownPolicyConfig.php line 117:\n  bower-asset/jquery 4.0.0 has no published-time";
        $result->setErrors([['source' => 'composer', 'message' => $message, 'container' => 'phpfpm', 'command' => 'composer outdated --all --format=json', 'exitCode' => 1]]);
        $entityManager->flush();

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController(DetectionResultCrudController::class)
            ->setAction(Crud::PAGE_DETAIL)
            ->setEntityId($result->getId())
            ->generateUrl();

        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        // The message keeps its line breaks instead of showing a JSON-escaped "\n".
        $this->assertSelectorTextContains('pre', 'has no published-time');
        $this->assertStringContainsString($message, $client->getCrawler()->filter('pre')->text(null, false));
        $this->assertSelectorTextContains('li code', 'composer outdated --all --format=json');
    }

    public function testDockerImagesFilterByRegistry(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get('doctrine')->getManager();
        $client->loginUser($entityManager->getRepository(User::class)->findOneBy([]));
        $container->get(DockerImageTagFactory::class)->setDockerImageTags($entityManager->getRepository(Installation::class)->findOneBy([]), [
            (object) ['name' => 'ghcr', 'image' => 'ghcr.io/probe-project/probe-serve', 'version' => '1.0.0'],
            (object) ['name' => 'hub', 'image' => 'probe-itkdev/php8.4-fpm', 'version' => '1.0.0'],
        ]);
        $entityManager->flush();

        $url = $container->get(AdminUrlGenerator::class)
            ->setController(DockerImageCrudController::class)
            ->setAction(Crud::PAGE_INDEX)
            ->set('filters', ['registry' => ['comparison' => '=', 'value' => 'ghcr.io']])
            ->generateUrl();

        $crawler = $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        // The fixtures hold ghcr.io images too.
        $rows = implode("\n", $crawler->filter('tbody tr[data-id]')->each(static fn (Crawler $row): string => $row->text()));
        $this->assertStringContainsString('probe-project', $rows);
        $this->assertStringNotContainsString('probe-itkdev', $rows);
    }

    /**
     * The advisory count of a repository links to the same advisories, through
     * the installations filter.
     */
    public function testRepoAdvisoryCountLinksToItsAdvisories(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get('doctrine')->getManager()->getRepository(User::class)->findOneBy([]));

        $links = $client->request('GET', '/admin/repo-advisories')->filter('table a .badge-danger')->each(
            static fn (Crawler $badge): array => [(int) $badge->text(), (string) $badge->ancestors()->filter('a')->first()->attr('href')],
        );
        $this->assertNotEmpty($links);

        foreach ($links as [$count, $href]) {
            $crawler = $client->request('GET', $href);
            $this->assertResponseIsSuccessful();
            $this->assertCount($count, $crawler->filter('tbody tr[data-id]'), $href);
        }
    }

    /**
     * A linked module and module version with one advisory, next to an
     * unlinked module and module version to sort against.
     *
     * @return array{Module, ModuleVersion, Package, PackageVersion}
     */
    private function createModuleWithAdvisory(ObjectManager $entityManager): array
    {
        $package = new Package()->setVendor('drupal')->setName('smoke_probe');
        $packageVersion = new PackageVersion()->setVersion('1.0.0');
        $package->addPackageVersion($packageVersion);
        $advisory = new Advisory()
            ->setAdvisoryId('SA-CONTRIB-2026-999')
            ->setAffectedVersions('<1.0.1')
            ->setTitle('Module smoke advisory')
            ->setLink('https://www.drupal.org/sa-contrib-2026-999')
            ->setReportedAt(new \DateTimeImmutable());
        $package->addAdvisory($advisory);
        $packageVersion->addAdvisory($advisory);

        $module = new Module()->setName('smoke_probe')->setPackage('Other')->setEnabled(true);
        $moduleVersion = new ModuleVersion()->setVersion('1.0.0');
        $module->addModuleVersion($moduleVersion);
        $package->addModule($module);
        $packageVersion->addModuleVersion($moduleVersion);

        $unlinkedModule = new Module()->setName('smoke_unlinked')->setPackage('Other')->setEnabled(true);
        $unlinkedModuleVersion = new ModuleVersion()->setVersion('1.0.0');
        $unlinkedModule->addModuleVersion($unlinkedModuleVersion);

        foreach ([$package, $packageVersion, $advisory, $module, $moduleVersion, $unlinkedModule, $unlinkedModuleVersion] as $entity) {
            $entityManager->persist($entity);
        }
        // Rows no installation uses are deleted on flush.
        $entityManager->getRepository(Installation::class)->findOneBy([])
            ->addPackageVersion($packageVersion)
            ->addModuleVersion($moduleVersion)
            ->addModuleVersion($unlinkedModuleVersion);
        $entityManager->flush();

        return [$module, $moduleVersion, $package, $packageVersion];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function deprecatedCrudControllerProvider(): iterable
    {
        yield 'OIDC' => [OIDCCrudController::class];
        yield 'ServiceCertificate' => [ServiceCertificateCrudController::class];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function crudControllerProvider(): iterable
    {
        yield 'Advisory' => [AdvisoryCrudController::class];
        yield 'DetectionResult' => [DetectionResultCrudController::class];
        yield 'DockerImage' => [DockerImageCrudController::class];
        yield 'DockerImageTag' => [DockerImageTagCrudController::class];
        yield 'Domain' => [DomainCrudController::class];
        yield 'GitRepo' => [GitRepoCrudController::class];
        yield 'GitTag' => [GitTagCrudController::class];
        yield 'HostContainer' => [HostContainerCrudController::class];
        yield 'Installation' => [InstallationCrudController::class];
        yield 'Module' => [ModuleCrudController::class];
        yield 'ModuleVersion' => [ModuleVersionCrudController::class];
        yield 'OIDC' => [OIDCCrudController::class];
        yield 'Package' => [PackageCrudController::class];
        yield 'PackageVersion' => [PackageVersionCrudController::class];
        yield 'Server' => [ServerCrudController::class];
        yield 'ServiceCertificate' => [ServiceCertificateCrudController::class];
        yield 'Site' => [SiteCrudController::class];
    }

    /**
     * The server shows all its routes and containers. The site and the installation show only the
     * routes to their dir, and only the containers in their dir.
     */
    #[DataProvider('traefikRoutesProvider')]
    public function testDetailPagesShowTheTraefikRoutes(string $controllerClass, string $entityClass, array $criteria, array $shown, array $hidden): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $client->loginUser($entityManager->getRepository(User::class)->findOneBy([]));

        $server = $entityManager->getRepository(Server::class)->findOneBy(['name' => 'web-prod-01.example.com']);
        $entity = $entityManager->getRepository($entityClass)->findOneBy(Server::class === $entityClass ? ['id' => $server->getId()] : [...$criteria, 'server' => $server]);

        $url = static::getContainer()->get(AdminUrlGenerator::class)
            ->setController($controllerClass)
            ->setAction(Crud::PAGE_DETAIL)
            ->setEntityId($entity->getId())
            ->generateUrl();

        $client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $routers = $client->getCrawler()->filter('table td code')->each(static fn (Crawler $node): string => $node->text());
        foreach ($shown as $name) {
            $this->assertContains($name, $routers);
        }
        foreach ($hidden as $name) {
            $this->assertNotContains($name, $routers);
        }
    }

    /**
     * The services of the host stacks have a "devops" badge on the Containers tab of the server.
     */
    public function testServerContainersMarkTheHostServices(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $client->loginUser($entityManager->getRepository(User::class)->findOneBy([]));
        $server = $entityManager->getRepository(Server::class)->findOneBy(['name' => 'web-prod-01.example.com']);

        $client->request('GET', static::getContainer()->get(AdminUrlGenerator::class)
            ->setController(ServerCrudController::class)
            ->setAction(Crud::PAGE_DETAIL)
            ->setEntityId($server->getId())
            ->generateUrl());

        $this->assertResponseIsSuccessful();
        $devops = $client->getCrawler()->filter('table tr')->reduce(
            static fn (Crawler $row): bool => str_contains($row->text(), 'devops'),
        )->each(static fn (Crawler $row): string => $row->filter('code')->first()->text());
        $this->assertSame(['traefik'], $devops);
    }

    /**
     * @return iterable<string, array{class-string, class-string, array<string, string>, list<string>, list<string>}>
     */
    public static function traefikRoutesProvider(): iterable
    {
        $cleanDir = ['rootDir' => '/data/www/clean_example_com/htdocs'];

        yield 'Server' => [ServerCrudController::class, Server::class, [], ['clean', 'clean-http', 'node-exporter'], []];
        yield 'Installation' => [InstallationCrudController::class, Installation::class, $cleanDir, ['clean', 'clean-http'], ['node-exporter']];
        yield 'Site' => [SiteCrudController::class, Site::class, $cleanDir, ['clean', 'clean-http'], ['node-exporter']];
        yield 'Server containers' => [ServerCrudController::class, Server::class, [], ['clean-phpfpm-1', 'clean-old-supervisor-1', 'adhoc-debug', 'traefik'], []];
        yield 'Installation containers' => [InstallationCrudController::class, Installation::class, $cleanDir, ['clean-phpfpm-1', 'clean-old-supervisor-1'], ['adhoc-debug']];
        yield 'Site containers' => [SiteCrudController::class, Site::class, $cleanDir, ['clean-phpfpm-1', 'clean-old-supervisor-1'], ['adhoc-debug']];
        yield 'Domain' => [DomainCrudController::class, Domain::class, ['address' => 'clean.example.com'], ['clean', 'clean-http'], ['node-exporter']];
    }
}
