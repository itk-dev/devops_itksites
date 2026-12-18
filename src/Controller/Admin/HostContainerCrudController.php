<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\TextMonospaceField;
use App\Entity\HostContainer;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;

/**
 * The Docker containers on the servers. Read only: the containers result of
 * each server replaces them.
 *
 * @extends AbstractCrudController<HostContainer>
 */
class HostContainerCrudController extends AbstractCrudController
{
    public const array FINDING_BADGES = [
        HostContainer::RESTART_LOOP => 'danger',
        HostContainer::GHOST => 'danger',
        HostContainer::LEFTOVER => 'danger',
        HostContainer::ORPHAN => 'danger',
        HostContainer::NO_INSTALLATION => 'warning',
        HostContainer::UNMANAGED => 'warning',
        HostContainer::UNTAGGED_IMAGE => 'secondary',
    ];

    public static function getEntityFqcn(): string
    {
        return HostContainer::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInPlural('Containers')
            ->setDefaultSort(['finding' => 'DESC', 'name' => 'ASC'])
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
        yield AssociationField::new('server');
        yield TextMonospaceField::new('name');
        yield ChoiceField::new('finding')->setChoices(HostContainer::FINDINGS)->renderAsBadges(self::FINDING_BADGES);
        yield TextField::new('composeProject', 'Project');
        yield TextField::new('composeService', 'Service')->hideOnIndex();
        yield AssociationField::new('installation');
        yield TextMonospaceField::new('workingDir')->hideOnIndex();
        yield TextMonospaceField::new('image');
        yield ArrayField::new('imageTags')->hideOnIndex();
        yield TextField::new('state');
        yield IntegerField::new('exitCode')->hideOnIndex();
        yield IntegerField::new('restartCount', 'Restarts');
        yield DateTimeField::new('containerCreatedAt', 'Created')->setTemplatePath('EasyAdminBundle/Fields/time_ago.html.twig');
        yield DateTimeField::new('startedAt', 'Started')->setTemplatePath('EasyAdminBundle/Fields/time_ago.html.twig')->hideOnIndex();
        yield AssociationField::new('detectionResult')->onlyOnDetail();
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('server')
            ->add(ChoiceFilter::new('finding')->setChoices(HostContainer::FINDINGS)->canSelectMultiple())
            ->add('state')
            ->add('composeProject')
        ;
    }
}
