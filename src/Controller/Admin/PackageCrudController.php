<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\AdvisoryCountField;
use App\Admin\Field\TextMonospaceField;
use App\Admin\Field\WarningField;
use App\Entity\Package;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/**
 * @extends AbstractCrudController<Package>
 */
class PackageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Package::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setDefaultSort(['advisoryCount' => 'DESC', 'warning' => 'DESC', 'vendor' => 'ASC', 'name' => 'ASC']);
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
        yield FormField::addTab('Package', 'fa fa-cube');
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Package', 'fa fa-cube');
        yield TextMonospaceField::new('vendor')->setColumns(6);
        yield TextMonospaceField::new('name')->setColumns(6);
        yield UrlField::new('packagistUrl')->setColumns(12)->hideOnIndex();
        yield TextField::new('description')->setColumns(12)->onlyOnDetail();
        yield WarningField::new('warning')->setColumns(12)->onlyOnDetail();
        yield DateTimeField::new('createdAt')->hideOnIndex()->setColumns(6);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Versions', 'fa fa-cubes');
        yield AssociationField::new('packageVersions')->setColumns(12)->setLabel(Crud::PAGE_DETAIL === $pageName ? false : 'Versions');
        yield AdvisoryCountField::new('advisoryCount')->onlyOnIndex()->setLabel('Adv.')->setCssClass('text-center');
        yield WarningField::new('warning')->onlyOnIndex()->setLabel('War.')->setCssClass('text-center');
        yield TextField::new('description')->onlyOnIndex();
        yield FormField::addFieldset('Modules', 'fa fa-puzzle-piece');
        yield AssociationField::new('modules', false)->onlyOnDetail()->setColumns(12);

        yield FormField::addTab('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()
            ->setBadge(static fn (Package $package): ?int => $package->getAdvisories()->count() ?: null, 'danger');
        yield FormField::addFieldset('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()->setHelp('The advisories for all the versions of the package.');
        yield AdvisoryCountField::new('advisories', false)->onlyOnDetail()->setColumns(12);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('vendor')
            ->add('name')
            ->add('type')
            ->add('license')
            ->add('abandoned')
        ;
    }
}
