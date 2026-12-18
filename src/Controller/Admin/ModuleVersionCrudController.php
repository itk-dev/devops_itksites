<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\AdvisoryCountField;
use App\Admin\Field\VersionField;
use App\Entity\ModuleVersion;
use App\Form\Type\Admin\SemverFilter;
use App\Trait\SemverSortableCrudControllerTrait;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;

/**
 * @extends AbstractCrudController<ModuleVersion>
 */
class ModuleVersionCrudController extends AbstractCrudController
{
    use SemverSortableCrudControllerTrait;

    public static function getEntityFqcn(): string
    {
        return ModuleVersion::class;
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
            ->add(Crud::PAGE_INDEX, DrupalReleaseCheckController::action($this->container->get('security.csrf.token_manager'), $this->container->get('doctrine')));
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Module version', 'fa fa-cubes');
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Version', 'fa fa-cubes');
        yield AssociationField::new('module')->setColumns(6);
        yield VersionField::new('version')->setColumns(6);
        yield AssociationField::new('composerPackageVersion')->onlyOnDetail()->setLabel('Composer package version')->setColumns(12);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Installations', 'fa fa-folder');
        yield AssociationField::new('installations')->setColumns(12)->setLabel(Crud::PAGE_DETAIL === $pageName ? false : null);
        yield AdvisoryCountField::new('composerPackageVersion.advisoryCount')->onlyOnIndex()->setLabel('Adv.')->setCssClass('text-center');

        yield FormField::addTab('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()
            ->setBadge(static fn (ModuleVersion $moduleVersion): ?int => $moduleVersion->getAdvisories()->count() ?: null, 'danger');
        yield FormField::addFieldset('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()->setHelp('The advisories for the Composer package version of the module version.');
        yield AdvisoryCountField::new('advisories', false)->onlyOnDetail()->setColumns(12);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('module')
            ->add(SemverFilter::new('version'))
        ;
    }

    #[\Override]
    protected function semverSortedProperties(): array
    {
        return ['version'];
    }
}
