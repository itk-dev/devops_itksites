<?php

declare(strict_types=1);

namespace App\Trait;

use App\Admin\Field\TraefikRoutersField;
use App\Entity\Domain;
use App\Entity\HostContainer;
use App\Entity\Installation;
use App\Entity\Server;
use App\Entity\Site;
use App\Entity\TraefikRouter;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;

/**
 * The "Traefik routes" and "Containers" tabs of a detail page. The badge of a
 * tab counts the items that need action, and it is not shown for zero.
 */
trait HostingTabsCrudControllerTrait
{
    /**
     * @param bool $server     Group the routes by site and show the dir of each container, for all the items of a server
     * @param bool $containers Add the "Containers" tab. A domain has no containers.
     *
     * @return iterable<FieldInterface>
     */
    private function hostingTabs(bool $server = false, bool $containers = true): iterable
    {
        yield FormField::addTab('Traefik routes', 'fa fa-route')->onlyOnDetail()
            ->setBadge(static fn (Server|Site|Installation|Domain $entity): ?int => count(array_filter(
                [...$entity->getTraefikRouters()],
                static fn (TraefikRouter $router): bool => [] !== $router->getErrors(),
            )) ?: null, 'danger');
        yield FormField::addFieldset('Routes', 'fa fa-route')->onlyOnDetail()
            ->setHelp($server ? 'The routes of the Traefik on the server, by site. Routes for the server itself come last.' : 'The routes to the dir of the installation.');
        // No label: the panel names the table, and a label takes width from it.
        $routers = TraefikRoutersField::new('traefikRouters', false)->onlyOnDetail()->setColumns(12);
        yield $server ? $routers->groupBySite() : $routers;

        if (!$containers) {
            return;
        }

        yield FormField::addTab('Containers', 'fa fa-box')->onlyOnDetail()
            ->setBadge(static fn (Server|Site|Installation $entity): ?int => $entity->getHostContainers()
                ->filter(static fn (HostContainer $container): bool => $container->needsAction())
                ->count() ?: null, 'danger');
        yield FormField::addFieldset('Containers', 'fa fa-box')->onlyOnDetail()
            ->setHelp(($server ? 'The Docker containers on the server.' : 'The Docker containers in the dir of the installation.').' Containers that need action come first.');
        yield Field::new('hostContainers', false)->setTemplatePath('EasyAdminBundle/Fields/host_containers.html.twig')
            ->setCustomOption('showDir', $server)->onlyOnDetail()->setColumns(12);
    }
}
