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
        yield TextField::new('displayName')->setColumns(6);
        yield TextMonospaceField::new('package')->setColumns(6);
        yield TextMonospaceField::new('name')->setColumns(6);
        yield AssociationField::new('moduleVersions')->setColumns(6);
        yield AdvisoryCountField::new('composerPackage.advisoryCount')->onlyOnIndex()->setLabel('Adv.')->setCssClass('text-center');
        yield AssociationField::new('composerPackage')->onlyOnDetail()->setLabel('Composer package');
        yield AdvisoryCountField::new('advisories')->onlyOnDetail();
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
