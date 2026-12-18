<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\AdvisoryCountField;
use App\Admin\Field\ChangesField;
use App\Admin\Field\EolTypeField;
use App\Admin\Field\RootDirField;
use App\Admin\Field\ServerTypeField;
use App\Admin\Field\VersionField;
use App\Entity\Installation;
use App\Form\Type\Admin\FrameworkFilter;
use App\Form\Type\Admin\HostingProviderFilter;
use App\Form\Type\Admin\SemverFilter;
use App\Form\Type\Admin\ServerTypeFilter;
use App\Trait\ExportCrudControllerTrait;
use App\Trait\HostingTabsCrudControllerTrait;
use App\Trait\SemverSortableCrudControllerTrait;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;

/**
 * @extends AbstractCrudController<Installation>
 */
class InstallationCrudController extends AbstractCrudController
{
    use HostingTabsCrudControllerTrait;

    /** @use ExportCrudControllerTrait<Installation> */
    use ExportCrudControllerTrait;
    use SemverSortableCrudControllerTrait;

    public static function getEntityFqcn(): string
    {
        return Installation::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->showEntityActionsInlined();
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::DELETE, Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $this->createExportAction());
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Installation', 'fa fa-folder');
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Framework', 'fa fa-layer-group');
        yield VersionField::new('type')->setColumns(6);
        yield VersionField::new('frameworkVersion', 'ver.')->setColumns(6);
        yield BooleanField::new('lts')->renderAsSwitch(false)->hideOnIndex()->setColumns(6);
        yield EolTypeField::new('eol')->hideOnIndex()->setColumns(6);
        yield VersionField::new('composerVersion', 'Comp.')->setColumns(6);
        yield ChangesField::new('gitChangesCount')->onlyOnIndex()->setLabel('Git');
        yield VersionField::new('gitTag.tag')->onlyOnIndex()->setLabel('Tag');
        yield FormField::addFieldset('Sites', 'fa fa-bookmark');
        yield AssociationField::new('sites', false)->hideOnIndex()->setColumns(12);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Hosting', 'fa fa-server');
        yield RootDirField::new('rootDir')->setColumns(12);
        yield ServerTypeField::new('server.type')->setLabel('Type')->setSortable(true)->setColumns(6);
        yield AssociationField::new('server')->setColumns(6);
        yield AssociationField::new('detectionResult')->hideOnIndex()->setColumns(12);
        yield DateTimeField::new('createdAt')->hideOnIndex()->setColumns(6);
        yield DateTimeField::new('detectionResult.lastContact')->hideOnIndex()->setColumns(6);

        yield FormField::addTab('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()
            ->setBadge(static fn (Installation $installation): ?int => $installation->getAdvisories()->count() ?: null, 'danger');
        yield FormField::addFieldset('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()->setHelp('The advisories for the installed packages.');
        yield AdvisoryCountField::new('advisories', false)->onlyOnDetail()->setColumns(12);

        yield FormField::addTab('Git', 'fa-brands fa-git-alt')->onlyOnDetail()
            ->setBadge(static fn (Installation $installation): ?int => $installation->getGitChangesCount() ?: null, 'warning');
        yield FormField::addFieldset('Git', 'fa-brands fa-git-alt')->onlyOnDetail()->setHelp('Uncommitted changes in the dir on the server need action: commit them, or remove them.');
        yield AssociationField::new('gitTag')->onlyOnDetail()->setColumns(6);
        yield ChangesField::new('gitChangesCount')->onlyOnDetail()->setColumns(6);
        // Not a CodeEditorField: its editor has no size when it starts in a hidden tab, so it shows nothing.
        yield Field::new('gitChanges')->onlyOnDetail()->setColumns(12)
            ->setTemplatePath('EasyAdminBundle/Fields/code_highlight.html.twig')
            ->setCustomOption('language', 'git-diff');

        yield from $this->hostingTabs();
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(FrameworkFilter::new('type'))
            ->add(SemverFilter::new('frameworkVersion', 'ver.'))
            ->add('lts')
            ->add('eol')
            ->add(SemverFilter::new('composerVersion', 'Comp.'))
            ->add('rootDir')
            ->add('server')
            ->add(ServerTypeFilter::new('server.type', 'Server type'))
            ->add(HostingProviderFilter::new('server.hostingProvider', 'Hosting provider'))
//            ->add(SystemFilter::new('system')->mapped(false))
        ;
    }

    #[\Override]
    protected function semverSortedProperties(): array
    {
        return ['frameworkVersion', 'composerVersion'];
    }
}
