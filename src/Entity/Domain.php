<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DomainRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DomainRepository::class)]
#[ORM\UniqueConstraint(name: 'site_address_idx', fields: ['site', 'address'])]
class Domain extends AbstractHandlerResult implements \Stringable
{
    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Assert\Length(
        min: 1,
        max: 255,
        minMessage: 'Your address must be longer than {{ limit }} characters',
        maxMessage: 'Your address cannot be longer than {{ limit }} characters',
    )]
    #[Groups(['export'])]
    private string $address;

    #[ORM\ManyToOne(targetEntity: Site::class, inversedBy: 'domains')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['export'])]
    private Site $site;

    #[\Override]
    public function __toString(): string
    {
        return $this->address;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): self
    {
        $this->address = $address;

        return $this;
    }

    /**
     * The Traefik routes of the server that have the domain as a host.
     *
     * @return list<TraefikRouter>
     */
    public function getTraefikRouters(): array
    {
        return array_values(array_filter(
            $this->getServer()->getTraefikRouters()->toArray(),
            fn (TraefikRouter $router): bool => in_array($this->address, $router->getHosts(), true),
        ));
    }

    /**
     * True when a Traefik route makes the domain public. Null when no route has the domain as a host.
     */
    public function isPublic(): ?bool
    {
        $routers = $this->getTraefikRouters();

        return [] === $routers ? null : array_any($routers, static fn (TraefikRouter $router): bool => $router->isPublic());
    }

    public function getSite(): Site
    {
        return $this->site;
    }

    public function setSite(Site $site): self
    {
        $this->site = $site;

        return $this;
    }
}
