<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\DomainField;
use App\Admin\Field\ExposureField;
use App\Admin\Field\ServerTypeField;
use App\Admin\Field\SiteTypeField;
use App\Entity\Domain;
use App\Form\Type\Admin\HostingProviderFilter;
use App\Form\Type\Admin\ServerTypeFilter;
use App\Trait\ExportCrudControllerTrait;
use App\Trait\HostingTabsCrudControllerTrait;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;

/**
 * @extends AbstractCrudController<Domain>
 */
class DomainCrudController extends AbstractCrudController
{
    use HostingTabsCrudControllerTrait;

    /** @use ExportCrudControllerTrait<Domain> */
    use ExportCrudControllerTrait;

    public static function getEntityFqcn(): string
    {
        return Domain::class;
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
        yield FormField::addTab('Domain', 'fa fa-link');
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Domain', 'fa fa-link');
        yield DomainField::new('address')->setColumns(12);
        yield ExposureField::new('public', 'Exposure')->onlyOnIndex();
        yield SiteTypeField::new('site.type')->hideOnIndex()->setColumns(6);
        yield AssociationField::new('site')->hideOnIndex()->setColumns(6);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Hosting', 'fa fa-server');
        yield ServerTypeField::new('server.type')->setLabel('Type')->setSortable(true)->setColumns(6);
        yield AssociationField::new('server')->setColumns(6);
        yield AssociationField::new('detectionResult')->hideOnIndex()->setColumns(12);
        yield DateTimeField::new('createdAt')->hideOnIndex()->setColumns(6);
        yield DateTimeField::new('detectionResult.lastContact')->hideOnIndex()->setColumns(6);

        yield from $this->hostingTabs(containers: false);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('address')
            ->add('site')
            ->add('server')
            ->add(ServerTypeFilter::new('server.type', 'Server type'))
            ->add(HostingProviderFilter::new('server.hostingProvider', 'Hosting provider'))
        ;
    }
}
