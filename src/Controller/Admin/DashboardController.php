<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Repository\AdvisoryRepository;
use App\Repository\SiteRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\GrayScale;
use EasyCorp\Bundle\EasyAdminBundle\Config\Theme;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly AdvisoryRepository $advisoryRepository,
        private readonly SiteRepository $siteRepository,
    ) {
    }

    #[\Override]
    public function index(): Response
    {
        $d = $this->adminUrlGenerator
            ->setController(ServerCrudController::class)->setAction(Crud::PAGE_INDEX)
            ->generateUrl();

        return $this->redirect($d);
    }

    #[\Override]
    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('<img src="/img/itk-sites-logo.png" width="170px" alt="ITK sites logo">')
            ->setFaviconPath('img/favicon.ico')
            ->renderContentMaximized()
            // The ITK Development design system: ITK blue (ITK cyan in dark
            // mode), cool slate grays and 6px corners, which EasyAdmin doubles
            // to the 12px the design uses for cards.
            ->setTheme(Theme::new()
                ->primaryColor('#007ba6', '#00a5cd')
                ->grays(GrayScale::SLATE)
                ->radius('6px'));
    }

    #[\Override]
    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::linkTo(ServerCrudController::class, 'Servers', 'fas fa-server');
        yield MenuItem::linkTo(InstallationCrudController::class, 'Installations', 'fas fa-folder');
        yield MenuItem::linkTo(SiteCrudController::class, 'Sites', 'fas fa-bookmark')->setBadge($this->siteRepository->countWithOpenAdvisories() ?: null, 'danger');
        yield MenuItem::linkTo(DomainCrudController::class, 'Domains', 'fas fa-link');
        yield MenuItem::linkTo(TraefikRouterCrudController::class, 'Routes', 'fas fa-route');
        // OIDC and Service certificates are deprecated. The controllers and
        // entities are kept so existing rows stay reachable by URL, but the
        // menu no longer invites new registrations.
        yield MenuItem::linkTo(SecurityContractCrudController::class, 'Service Agreements', 'fas fa-file-contract');
        yield MenuItem::section('Dependencies');
        yield MenuItem::linkTo(PackageCrudController::class, 'Packages', 'fas fa-cube');
        yield MenuItem::linkTo(PackageVersionCrudController::class, 'Package Versions', 'fas fa-cubes');
        // `?: null` because EasyAdmin hides a badge whose content is null but
        // renders a literal "0" for a zero count, which is noise on a menu item.
        yield MenuItem::linkTo(AdvisoryCrudController::class, 'Advisories', 'fas fa-skull-crossbones')->setBadge($this->advisoryRepository->count([]) ?: null, 'dark');
        yield MenuItem::linkToRoute('Repo advisories', 'fas fa-shield-virus', 'admin_repo_advisories');
        yield MenuItem::linkTo(ModuleCrudController::class, 'Modules', 'fas fa-cube');
        yield MenuItem::linkTo(ModuleVersionCrudController::class, 'Modules Versions', 'fas fa-cubes');
        yield MenuItem::linkTo(DockerImageCrudController::class, 'Docker Images', 'fas fa-cube');
        yield MenuItem::linkTo(DockerImageTagCrudController::class, 'Docker Image Tags', 'fas fa-cubes');
        yield MenuItem::linkTo(GitRepoCrudController::class, 'Git Repositories', 'fa-brands fa-github');
        yield MenuItem::linkTo(GitTagCrudController::class, 'Git Tags', 'fa-brands fa-git-alt');
        yield MenuItem::section('Results');
        yield MenuItem::linkTo(DetectionResultCrudController::class, 'Detection Results', 'fas fa-upload');
    }

    /**
     * The admin JS and styles reach admin pages only from here: the `admin`
     * Reprise entry (assets/admin.js, which imports assets/styles/admin.css)
     * loads on every dashboard and CRUD page.
     */
    #[\Override]
    public function configureAssets(): Assets
    {
        return Assets::new()->addRepriseEntry('admin');
    }

    #[\Override]
    public function configureCrud(): Crud
    {
        return Crud::new()
            // this defines the pagination size for all CRUD controllers
            // (each CRUD controller can override this value if needed)
            ->setDateTimeFormat('yyyy-MM-dd HH:mm:ss')
            ->setPageTitle('detail', '%entity_label_singular%: %entity_as_string%')
        ;
    }
}
