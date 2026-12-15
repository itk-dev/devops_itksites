<?php

declare(strict_types=1);

namespace App\Admin\Field;

use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\FieldTrait;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * A table of Traefik routers, for detail pages.
 */
class TraefikRoutersField implements FieldInterface
{
    use FieldTrait;

    public const string OPTION_SHOW_SITE = 'showSite';

    public static function new(string $propertyName, TranslatableInterface|string|bool|null $label = null): self
    {
        return new self()
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setTemplatePath('EasyAdminBundle/Fields/traefik_routers.html.twig')
            ->setCustomOption(self::OPTION_SHOW_SITE, false);
    }

    /**
     * Show the installation of each router. For a list of all the routers of a server.
     */
    public function showSite(): self
    {
        $this->setCustomOption(self::OPTION_SHOW_SITE, true);

        return $this;
    }
}
