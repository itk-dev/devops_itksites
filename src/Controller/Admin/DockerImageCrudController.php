<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\TextMonospaceField;
use App\Entity\DockerImage;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * @extends AbstractCrudController<DockerImage>
 */
class DockerImageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return DockerImage::class;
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
        yield FormField::addFieldset('Image', 'fa fa-cube');
        yield TextField::new('registry')->setColumns(12);
        yield TextMonospaceField::new('organization')->setColumns(6);
        yield TextMonospaceField::new('repository')->setColumns(6);
        yield TextField::new('description')->setColumns(12)->hideOnIndex();
        yield DateTimeField::new('createdAt')->hideOnIndex()->setColumns(6);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Tags', 'fa fa-tags');
        yield AssociationField::new('dockerImageTags')->setColumns(12)->setLabel(Crud::PAGE_DETAIL === $pageName ? false : null);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('registry')
            ->add('organization')
            ->add('repository')
        ;
    }
}
