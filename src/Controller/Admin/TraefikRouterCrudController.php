<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\TraefikRouter;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NullFilter;

/**
 * The Traefik routers of all servers. Derived from the traefik results, so read only.
 *
 * @extends AbstractCrudController<TraefikRouter>
 */
class TraefikRouterCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return TraefikRouter::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Route')
            ->setEntityLabelInPlural('Routes')
            ->setDefaultSort(['name' => 'ASC'])
            ->showEntityActionsInlined();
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
        yield TextField::new('name');
        yield TextField::new('provider');
        yield ArrayField::new('hosts');
        yield BooleanField::new('public')->renderAsSwitch(false);
        yield ArrayField::new('entryPoints')->hideOnIndex();
        yield TextField::new('rule')->hideOnIndex();
        yield ArrayField::new('middlewares')->hideOnIndex();
        yield TextField::new('service')->hideOnIndex();
        yield TextField::new('status')->hideOnIndex();
        yield ArrayField::new('errors')->hideOnIndex();
        yield AssociationField::new('installation');
        yield TextField::new('container');
        yield AssociationField::new('server');
        yield AssociationField::new('detectionResult')->hideOnIndex();
        yield DateTimeField::new('createdAt')->hideOnIndex();
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('server')
            ->add(NullFilter::new('installation', 'Linked')->setChoiceLabels('Server only', 'Linked to an installation'))
            ->add(BooleanFilter::new('public'))
            ->add('provider');
    }
}
