<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\VersionField;
use App\Entity\DockerImageTag;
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

/**
 * @extends AbstractCrudController<DockerImageTag>
 */
class DockerImageTagCrudController extends AbstractCrudController
{
    use SemverSortableCrudControllerTrait;

    public static function getEntityFqcn(): string
    {
        return DockerImageTag::class;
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
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Tag', 'fa fa-tag');
        yield AssociationField::new('dockerImage')->setColumns(12);
        yield VersionField::new('tag')->setColumns(6);
        yield DateTimeField::new('createdAt')->hideOnIndex()->setColumns(6);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Installations', 'fa fa-folder');
        yield AssociationField::new('installations')->setColumns(12)->setLabel(Crud::PAGE_DETAIL === $pageName ? false : null);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('dockerImage')
            ->add(SemverFilter::new('tag'))
        ;
    }

    #[\Override]
    protected function semverSortedProperties(): array
    {
        return ['tag'];
    }
}
