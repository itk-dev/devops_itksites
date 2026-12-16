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
        yield AssociationField::new('module')->setColumns(6);
        yield VersionField::new('version')->setColumns(6);
        yield AssociationField::new('installations')->setColumns(6);
        yield AdvisoryCountField::new('composerPackageVersion.advisoryCount')->onlyOnIndex()->setLabel('Adv.')->setCssClass('text-center');
        yield AssociationField::new('composerPackageVersion')->onlyOnDetail()->setLabel('Composer package version');
        yield AdvisoryCountField::new('advisories')->onlyOnDetail();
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
