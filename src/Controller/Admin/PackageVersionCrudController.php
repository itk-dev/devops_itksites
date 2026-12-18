<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\AdvisoryCountField;
use App\Admin\Field\LatestStatusField;
use App\Admin\Field\VersionField;
use App\Entity\PackageVersion;
use App\Form\Type\Admin\SemverFilter;
use App\Trait\SemverSortableCrudControllerTrait;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/**
 * @extends AbstractCrudController<PackageVersion>
 */
class PackageVersionCrudController extends AbstractCrudController
{
    use SemverSortableCrudControllerTrait;

    public static function getEntityFqcn(): string
    {
        return PackageVersion::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setDefaultSort(['advisoryCount' => 'DESC', 'package' => 'ASC']);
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
        yield FormField::addTab('Package version', 'fa fa-cubes');
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Version', 'fa fa-cubes');
        yield AssociationField::new('package')->setColumns(12);
        yield VersionField::new('version')->setColumns(6);
        yield VersionField::new('latest')->setColumns(6);
        yield AdvisoryCountField::new('advisoryCount')->onlyOnIndex()->setLabel('Adv.')->setCssClass('text-center');
        yield LatestStatusField::new('latestStatus')->setColumns(6);
        yield UrlField::new('packagistUrl')->setColumns(12)->hideOnIndex();
        yield DateTimeField::new('createdAt')->hideOnIndex()->setColumns(6);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Installations', 'fa fa-folder');
        yield AssociationField::new('installations')->setColumns(12)->setLabel(Crud::PAGE_DETAIL === $pageName ? false : null);
        yield FormField::addFieldset('Modules', 'fa fa-puzzle-piece');
        yield AssociationField::new('moduleVersions', false)->onlyOnDetail()->setColumns(12);

        yield FormField::addTab('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()
            ->setBadge(static fn (PackageVersion $packageVersion): ?int => $packageVersion->getAdvisories()->count() ?: null, 'danger');
        yield FormField::addFieldset('Advisories', 'fa fa-skull-crossbones')->onlyOnDetail()->setHelp('The advisories that affect this version.');
        yield AdvisoryCountField::new('advisories', false)->onlyOnDetail()->setColumns(12);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('package')
            ->add(SemverFilter::new('version'))
            ->add(SemverFilter::new('latest'))
            ->add('latestStatus')
            ->add('drupalInsecure')
        ;
    }

    #[\Override]
    protected function semverSortedProperties(): array
    {
        return ['version', 'latest'];
    }
}
