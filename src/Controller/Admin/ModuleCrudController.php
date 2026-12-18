<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\AdvisoryCountField;
use App\Admin\Field\TextMonospaceField;
use App\Entity\Module;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * @extends AbstractCrudController<Module>
 */
class ModuleCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Module::class;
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
        yield FormField::addTab('Module', 'fa fa-puzzle-piece');
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Module', 'fa fa-puzzle-piece');
        yield TextField::new('displayName')->setColumns(12);
        yield TextMonospaceField::new('package')->setColumns(6);
        yield TextMonospaceField::new('name')->setColumns(6);
        yield AssociationField::new('composerPackage')->onlyOnDetail()->setLabel('Composer package')->setColumns(12);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Versions', 'fa fa-cubes');
        yield AssociationField::new('moduleVersions')->setColumns(12)->setLabel(Crud::PAGE_DETAIL === $pageName ? false : null);
        yield AdvisoryCountField::new('composerPackage.advisoryCount')->onlyOnIndex()->setLabel('Adv.')->setCssClass('text-center');

        yield FormField::addTab('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()
            ->setBadge(static fn (Module $module): ?int => $module->getAdvisories()->count() ?: null, 'danger');
        yield FormField::addFieldset('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()->setHelp('The advisories for the Composer package of the module.');
        yield AdvisoryCountField::new('advisories', false)->onlyOnDetail()->setColumns(12);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('package')
            ->add('name')
        ;
    }
}
