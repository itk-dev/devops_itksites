<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\RootDirField;
use App\Admin\Field\ServerTypeField;
use App\Admin\Field\TextMonospaceField;
use App\Admin\Field\VersionField;
use App\Entity\DetectionResult;
use App\Form\Type\Admin\DetectionFilter;
use App\Trait\SemverSortableCrudControllerTrait;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NullFilter;

/**
 * @extends AbstractCrudController<DetectionResult>
 */
class DetectionResultCrudController extends AbstractCrudController
{
    use SemverSortableCrudControllerTrait;

    public static function getEntityFqcn(): string
    {
        return DetectionResult::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->showEntityActionsInlined()->setDefaultSort(['lastContact' => 'DESC']);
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
        yield FormField::addTab('Detection result', 'fa fa-upload');
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Detection result', 'fa fa-upload');
        yield TextMonospaceField::new('id')->hideOnIndex()->setColumns(12);
        yield VersionField::new('type')->setColumns(4);
        yield RootDirField::new('rootDir')->setColumns(12);
        yield ServerTypeField::new('server.type')->setLabel('Type')->setColumns(6);
        yield AssociationField::new('server')->setColumns(6);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Processing', 'fa fa-gears');
        yield DateTimeField::new('createdAt')->hideOnIndex()->setColumns(6);
        yield DateTimeField::new('modifiedAt')->hideOnIndex()->setColumns(6);
        yield DateTimeField::new('lastContact')->setColumns(6);
        yield DateTimeField::new('processedAt')->setColumns(6);
        yield TextMonospaceField::new('harvesterVersion')->setColumns(6);

        yield FormField::addTab('Messages', 'fa fa-comment-dots')->onlyOnDetail()
            ->setBadge(static fn (DetectionResult $result): ?int => count($result->getErrors()) + count($result->getProcessingErrors()) ?: null, 'danger');
        yield FormField::addFieldset('Processing errors', 'fa fa-circle-exclamation')->onlyOnDetail()->setHelp('Errors from this application when it processed the result.');
        yield Field::new('processingErrors', false)->onlyOnDetail()->setColumns(12)
            ->setTemplatePath('EasyAdminBundle/Fields/sources.html.twig');
        yield FormField::addFieldset('Harvester errors', 'fa fa-circle-exclamation')->onlyOnDetail();
        yield Field::new('errors', false)->onlyOnDetail()->setColumns(12)
            ->setTemplatePath('EasyAdminBundle/Fields/harvester_messages.html.twig');
        yield FormField::addFieldset('Harvester warnings', 'fa fa-triangle-exclamation')->onlyOnDetail();
        yield Field::new('warnings', false)->onlyOnDetail()->setColumns(12)
            ->setTemplatePath('EasyAdminBundle/Fields/harvester_messages.html.twig');

        yield FormField::addTab('Data', 'fa fa-code')->onlyOnDetail();
        yield FormField::addFieldset('Data', 'fa fa-code')->onlyOnDetail()->setHelp('The data that the harvester sent.');
        yield Field::new('prettyData', false)->onlyOnDetail()->setColumns(12)
            ->setTemplatePath('EasyAdminBundle/Fields/code_highlight.html.twig')
            ->setCustomOption('language', 'json');
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(DetectionFilter::new('type'))
            ->add('rootDir')
            ->add('server')
            ->add('lastContact')
            ->add(NullFilter::new('processedAt')->setChoiceLabels('Not processed', 'Processed'))
        ;
    }

    #[\Override]
    protected function semverSortedProperties(): array
    {
        return ['harvesterVersion'];
    }
}
