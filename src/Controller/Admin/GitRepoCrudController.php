<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\TextMonospaceField;
use App\Entity\GitRepo;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/**
 * @extends AbstractCrudController<GitRepo>
 */
class GitRepoCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return GitRepo::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setDefaultSort(['organization' => 'ASC', 'repo' => 'ASC'])
        ;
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
        yield FormField::addFieldset('Repository', 'fa-brands fa-github');
        yield TextField::new('provider')->setColumns(6);
        yield UrlField::new('url')->setColumns(6)->hideOnIndex();
        yield TextMonospaceField::new('organization')->setColumns(6);
        yield TextMonospaceField::new('repo')->setColumns(6);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Tags', 'fa fa-tags');
        yield AssociationField::new('gitTags')->setColumns(12)->setLabel(Crud::PAGE_DETAIL === $pageName ? false : null);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('provider')
            ->add('organization')
            ->add('repo')
        ;
    }
}
