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

    public const string OPTION_GROUP_BY_SITE = 'groupBySite';

    public static function new(string $propertyName, TranslatableInterface|string|bool|null $label = null): self
    {
        return new self()
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setTemplatePath('EasyAdminBundle/Fields/traefik_routers.html.twig')
            ->setCustomOption(self::OPTION_GROUP_BY_SITE, false);
    }

    /**
     * Group the routers by installation, with links to the sites. For a list of all the routers of a server.
     */
    public function groupBySite(): self
    {
        $this->setCustomOption(self::OPTION_GROUP_BY_SITE, true);

        return $this;
    }
}
