<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\AffectedSitesField;
use App\Admin\Field\SourcesField;
use App\Admin\Field\TextMonospaceField;
use App\Entity\Advisory;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

/**
 * @extends AbstractCrudController<Advisory>
 */
class AdvisoryCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Advisory::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setDefaultSort(['reportedAt' => 'DESC'])
            ->setHelp(Crud::PAGE_INDEX, sprintf('drupal.org last checked %s', DrupalReleaseCheckController::lastChecked($this->container->get('doctrine'))));
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, DrupalReleaseCheckController::action($this->container->get('security.csrf.token_manager'), $this->container->get('doctrine')))
            ->remove(Crud::PAGE_INDEX, Action::NEW)
            ->remove(Crud::PAGE_INDEX, Action::EDIT)
            ->remove(Crud::PAGE_INDEX, Action::DELETE)
            ->remove(Crud::PAGE_DETAIL, Action::EDIT)
            ->remove(Crud::PAGE_DETAIL, Action::DELETE);
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Advisory', 'fa fa-skull-crossbones');
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Package', 'fa fa-cube');
        yield AssociationField::new('package')->setColumns(12);
        yield TextMonospaceField::new('affectedVersions')->setColumns(12)->onlyOnDetail();
        yield AssociationField::new('packageVersions')->setLabel('Versions')->setColumns(12);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Advisory', 'fa fa-skull-crossbones');
        yield TextMonospaceField::new('advisoryId')->setColumns(6)->onlyOnDetail()
            // Packagist issues the PKSA id, so the id links to its page there.
            ->setTemplatePath('EasyAdminBundle/Fields/advisory_id.html.twig');
        yield TextMonospaceField::new('cve')->setColumns(6)->setLabel('CVE')
            ->setTemplatePath('EasyAdminBundle/Fields/cve.html.twig');
        yield TextField::new('title')->setColumns(12);
        yield UrlField::new('link')->setColumns(12)->onlyOnDetail();
        yield DateField::new('reportedAt')->setColumns(6)->onlyOnIndex();
        yield DateTimeField::new('reportedAt')->setColumns(6)->onlyOnDetail();
        yield SourcesField::new('sourceLinks')->setColumns(6)->setLabel('Reported by')->onlyOnDetail();

        yield FormField::addTab('Affected sites', 'fa fa-bookmark')->onlyOnDetail()
            ->setBadge(static fn (Advisory $advisory): ?int => $advisory->getSites()->count() ?: null, 'danger');
        yield FormField::addFieldset('Affected sites', 'fa fa-bookmark')->onlyOnDetail()->setHelp('The sites with an installed version of the package that the advisory affects.');
        // The tab names the table on the detail page.
        yield AffectedSitesField::new('sites')->setLabel(Crud::PAGE_DETAIL === $pageName ? false : 'Affected Sites')->setColumns(12);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('package')->canSelectMultiple())
            ->add(EntityFilter::new('packageVersions')->canSelectMultiple())
            ->add(EntityFilter::new('installations')->canSelectMultiple())
            ->add('advisoryId')
            ->add('cve')
            ->add('reportedAt')
        ;
    }
}
