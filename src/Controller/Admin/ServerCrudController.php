<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Field\TextMonospaceField;
use App\Entity\Server;
use App\Form\Type\Admin\HostingProviderFilter;
use App\Form\Type\Admin\MariaDbVersionFilter;
use App\Form\Type\Admin\SemverFilter;
use App\Form\Type\Admin\ServerTypeFilter;
use App\Form\Type\Admin\SystemFilter;
use App\Trait\HostingTabsCrudControllerTrait;
use App\Trait\SemverSortableCrudControllerTrait;
use App\Types\DatabaseVersionType;
use App\Types\HostingProviderType;
use App\Types\ServerTypeType;
use App\Types\SystemType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @extends AbstractFullCrudController<Server>
 */
class ServerCrudController extends AbstractFullCrudController
{
    use HostingTabsCrudControllerTrait;
    use SemverSortableCrudControllerTrait;

    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Server::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        if ($this->requestStack->getSession()->remove('confetti')) {
            $crud->overrideTemplate('layout', 'EasyAdminBundle/layout.html.twig');
        }

        $crud->showEntityActionsInlined();

        return $crud;
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Server', 'fa fa-server');
        // Two columns of panels. The order of the fields also sets the order of the columns on the index page.
        yield FormField::addColumn(6);
        yield FormField::addFieldset('Server', 'fa fa-server');
        yield TextField::new('name')->setColumns(12)->setTemplatePath('EasyAdminBundle/Fields/copy_text.html.twig');
        yield AssociationField::new('installations')->setColumns(12);
        yield ChoiceField::new('type')->setChoices(ServerTypeType::CHOICES)->renderExpanded()->setColumns(12)->setTemplatePath('EasyAdminBundle/Fields/server_type.html.twig');
        yield ChoiceField::new('hostingProvider')->setChoices(HostingProviderType::CHOICES)->setColumns(6)->setTemplatePath('EasyAdminBundle/Fields/hosting_provider.html.twig')->setLabel('Host. Pro.');
        yield TextField::new('hostingProviderName')->setColumns(6)->hideOnIndex();
        yield TextField::new('apiKey')->setColumns(12)->setFormTypeOptions(['disabled' => 'true'])->onlyOnDetail()->setTemplatePath('EasyAdminBundle/Fields/code.html.twig');
        yield FormField::addFieldset('Network', 'fa fa-network-wired');
        yield TextField::new('internalIp')->setColumns(6)->setTemplatePath('EasyAdminBundle/Fields/code.html.twig')->hideOnIndex();
        yield TextField::new('externalIp')->setColumns(6)->setTemplatePath('EasyAdminBundle/Fields/code.html.twig')->hideOnIndex();
        yield FormField::addFieldset('Notes', 'fa fa-note-sticky');
        yield TextField::new('serviceDeskTicket')->setColumns(12)->hideOnIndex();
        yield TextareaField::new('usedFor')->hideOnIndex()->setColumns(12);
        yield TextareaField::new('note')->hideOnIndex()->setColumns(12);
        yield FormField::addColumn(6);
        yield FormField::addFieldset('System', 'fa fa-microchip');
        yield ChoiceField::new('databaseVersion')->setChoices(DatabaseVersionType::CHOICES)->renderExpanded()->setColumns(6)->setTemplatePath('EasyAdminBundle/Fields/db_version.html.twig')->setLabel('DB ver.');
        yield ChoiceField::new('system')->setChoices(SystemType::CHOICES)->renderExpanded()->setColumns(6)->setTemplatePath('EasyAdminBundle/Fields/version.html.twig');
        yield DateTimeField::new('lastContactAt')->hideOnForm()->setColumns(6)->setTemplatePath('EasyAdminBundle/Fields/time_ago.html.twig');
        yield TextMonospaceField::new('harvesterVersion')->hideOnForm()->setColumns(6);
        yield FormField::addFieldset('Options', 'fa fa-toggle-on');
        yield BooleanField::new('aarhusSsl')->setColumns(4)->hideOnIndex();
        yield BooleanField::new('letsEncryptSsl')->setColumns(4)->hideOnIndex();
        yield BooleanField::new('veeam')->setColumns(4)->hideOnIndex();
        yield BooleanField::new('azureBackup')->setColumns(4)->hideOnIndex();
        yield BooleanField::new('monitoring')->setColumns(4)->hideOnIndex();

        yield from $this->hostingTabs(server: true);
    }

    #[\Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('name')
            ->add(HostingProviderFilter::new('hostingProvider'))
            ->add(MariaDbVersionFilter::new('databaseVersion'))
            ->add(ServerTypeFilter::new('type'))
            ->add(SystemFilter::new('system'))
            ->add(SemverFilter::new('harvesterVersion'))
        ;
    }

    #[\Override]
    protected function semverSortedProperties(): array
    {
        return ['harvesterVersion'];
    }
}
