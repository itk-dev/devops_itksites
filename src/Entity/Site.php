<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Doctrine\Filter\SemverFilter;
use App\Repository\SiteRepository;
use App\Types\HostingProviderType;
use App\Types\ServerTypeType;
use App\Types\SiteType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    normalizationContext: ['groups' => ['export']],
    security: "is_granted('ROLE_USER')",
)]
// Mirrors the filters in App\Controller\Admin\SiteCrudController.
#[GetCollection(parameters: [
    'primaryDomain' => new QueryParameter(filter: new PartialSearchFilter(), property: 'primaryDomain', description: 'Primary domain contains'),
    'configFilePath' => new QueryParameter(filter: new PartialSearchFilter(), property: 'configFilePath', description: 'Config file path contains'),
    'phpVersion' => new QueryParameter(filter: new SemverFilter('PHP version'), property: 'phpVersion'),
    'serverName' => new QueryParameter(filter: new ExactFilter(), property: 'server.name', description: 'Server name'),
    'serverType' => new QueryParameter(
        filter: new ExactFilter(),
        property: 'server.type',
        schema: ['type' => 'string', 'enum' => [ServerTypeType::PROD, ServerTypeType::STG, ServerTypeType::DEVOPS, ServerTypeType::GPU]],
        description: 'Server type',
    ),
    'hostingProvider' => new QueryParameter(
        filter: new ExactFilter(),
        property: 'server.hostingProvider',
        schema: ['type' => 'string', 'enum' => [
            HostingProviderType::AZURE,
            HostingProviderType::DBC,
            HostingProviderType::IT_RELATION,
            HostingProviderType::IT_RELATION_ADM,
            HostingProviderType::IT_RELATION_DMZ,
            HostingProviderType::HETZNER,
        ]],
        description: 'Hosting provider',
    ),
])]
#[ORM\Entity(repositoryClass: SiteRepository::class)]
#[ORM\UniqueConstraint(name: 'server_rootDir_configFilePath_idx', fields: ['server', 'rootDir', 'configFilePath'])]
class Site extends AbstractHandlerResult implements \Stringable
{
    #[ORM\Column(type: Types::STRING, length: 10)]
    #[Assert\Length(
        min: 1,
        max: 10,
        minMessage: 'Your php version string cannot be empty',
        maxMessage: 'Your php version string cannot be longer than {{ limit }} characters',
    )]
    #[Assert\NotNull]
    #[Groups(['export'])]
    #[SerializedName('PHP version')]
    private string $phpVersion = '';

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Assert\Length(
        min: 1,
        max: 255,
        minMessage: 'Your config file path cannot be empty',
        maxMessage: 'Your config file path cannot be longer than {{ limit }} characters',
    )]
    #[Assert\NotNull]
    private string $configFilePath = '';

    /** @var Collection<Domain> */
    #[ORM\OneToMany(targetEntity: Domain::class, mappedBy: 'site', cascade: ['persist'])]
    #[Assert\Count(
        min: 1,
        minMessage: 'A site must have at least one domain'
    )]
    private Collection $domains;

    #[ORM\ManyToOne(targetEntity: Installation::class, inversedBy: 'sites')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Installation $installation;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: false)]
    #[Groups(['export'])]
    #[SerializedName('Primary domain')]
    private string $primaryDomain;

    #[ORM\Column(type: Types::STRING, length: 25)]
    #[Groups(['export'])]
    #[SerializedName('Type')]
    private string $type = '';

    public function __construct()
    {
        $this->domains = new ArrayCollection();
    }

    #[\Override]
    public function __toString(): string
    {
        if (SiteType::DOCKER === $this->type) {
            return str_replace('/data/www', '.', $this->getRootDir());
        }

        return str_replace('/etc/nginx/sites-enabled', '.', $this->configFilePath);
    }

    public function getPhpVersion(): ?string
    {
        return $this->phpVersion;
    }

    public function setPhpVersion(string $phpVersion): self
    {
        $this->phpVersion = $phpVersion;

        return $this;
    }

    public function getConfigFilePath(): ?string
    {
        return $this->configFilePath;
    }

    public function setConfigFilePath(string $configFilePath): self
    {
        $this->configFilePath = $configFilePath;

        return $this;
    }

    /**
     * @return Collection<int, Domain>
     */
    public function getDomains(): Collection
    {
        return $this->domains;
    }

    /**
     * @param Collection<int, Domain> $newDomains
     *
     * @return $this
     */
    public function setDomains(Collection $newDomains): static
    {
        /** @var Domain $domain */
        foreach ($this->domains as $domain) {
            if (!$newDomains->contains($domain)) {
                $this->domains->removeElement($domain);
            }
        }

        /** @var Domain $newDomain */
        foreach ($newDomains as $newDomain) {
            $this->addDomain($newDomain);
        }

        return $this;
    }

    public function addDomain(Domain $domain): self
    {
        if (!$this->domains->contains($domain)) {
            $this->domains[] = $domain;
            $domain->setSite($this);
        }

        $this->updatePrimaryDomain();

        return $this;
    }

    public function getInstallation(): Installation
    {
        return $this->installation;
    }

    /**
     * The routes to the installation of the site.
     *
     * @return Collection<int, TraefikRouter>
     */
    public function getTraefikRouters(): Collection
    {
        return $this->installation->getTraefikRouters();
    }

    /**
     * The Docker containers of the installation of the site.
     *
     * @return Collection<int, HostContainer>
     */
    public function getHostContainers(): Collection
    {
        return $this->installation->getHostContainers();
    }

    public function setInstallation(Installation $installation): self
    {
        $this->installation = $installation;

        return $this;
    }

    public function getPrimaryDomain(): ?string
    {
        return $this->primaryDomain;
    }

    /**
     * Update primary domain for the site.
     *
     * For sites with multiple domains we consider the domain with the
     * lowest number of subdomains to be the primary domain. E.g. for
     * these domains the first is the primary:
     * - 360.aarhuskommune.dk
     * - 360.aarhuskommune.dk.srvitkphp74.itkdev.dk
     */
    private function updatePrimaryDomain(): void
    {
        $domainCount = count($this->domains);

        if ($domainCount >= 1) {
            $address = $this->domains->first()->getAddress();
            $segments = count(explode('.', (string) $address));
            $this->primaryDomain = $address;

            if ($domainCount > 1) {
                foreach ($this->domains as $domain) {
                    if ($segments > count(explode('.', (string) $domain->getAddress()))) {
                        $segments = count(explode('.', (string) $domain->getAddress()));
                        $this->primaryDomain = $domain->getAddress();
                    }
                }
            }
        }
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    /**
     * @return Collection<int, Advisory>
     */
    public function getAdvisories(): Collection
    {
        return $this->installation->getAdvisories();
    }

    public function getAdvisoryCount(): int
    {
        return $this->getAdvisories()->count();
    }
}
