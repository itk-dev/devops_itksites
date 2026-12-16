<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AdvisoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AdvisoryRepository::class)]
class Advisory extends AbstractBaseEntity implements \Stringable
{
    /**
     * The source name of the advisories from drupal.org. Composer audit does not report them.
     */
    public const string DRUPAL_SOURCE = 'Drupal';

    private const string CVE_RECORD_URL_PATTERN = 'https://www.cve.org/CVERecord?id=%s';
    private const string PACKAGIST_ADVISORY_URL_PATTERN = 'https://packagist.org/security-advisories/%s';
    private const string GITHUB_ADVISORY_URL_PATTERN = 'https://github.com/advisories/%s';
    private const string FRIENDS_OF_PHP_ADVISORY_URL_PATTERN = 'https://github.com/FriendsOfPHP/security-advisories/blob/master/%s';
    private const string DRUPAL_ADVISORY_URL_PATTERN = 'https://www.drupal.org/%s';

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\Length(max: 255)]
    private ?string $advisoryId = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $affectedVersions = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $title = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $cve = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $link = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $reportedAt = null;

    #[ORM\Column(type: Types::JSON)]
    private array $sources = [];

    #[ORM\ManyToMany(targetEntity: PackageVersion::class, mappedBy: 'advisories')]
    private Collection $packageVersions;

    #[ORM\ManyToMany(targetEntity: Installation::class, mappedBy: 'advisories')]
    private Collection $installations;

    #[ORM\ManyToOne(inversedBy: 'advisories')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Package $package = null;

    public function __construct()
    {
        $this->packageVersions = new ArrayCollection();
        $this->installations = new ArrayCollection();
    }

    #[\Override]
    public function __toString(): string
    {
        $id = $this->cve ?? $this->advisoryId;

        return $id.' | '.$this->title;
    }

    public function getAdvisoryId(): ?string
    {
        return $this->advisoryId;
    }

    public function setAdvisoryId(string $advisoryId): self
    {
        $this->advisoryId = $advisoryId;

        return $this;
    }

    public function getAffectedVersions(): ?string
    {
        return $this->affectedVersions;
    }

    public function setAffectedVersions(string $affectedVersions): self
    {
        $this->affectedVersions = $affectedVersions;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getCve(): ?string
    {
        return $this->cve;
    }

    public function setCve(string $cve): self
    {
        $this->cve = $cve;

        return $this;
    }

    public function getLink(): ?string
    {
        return $this->link;
    }

    public function setLink(string $link): self
    {
        $this->link = $link;

        return $this;
    }

    public function getReportedAt(): ?\DateTimeImmutable
    {
        return $this->reportedAt;
    }

    public function setReportedAt(\DateTimeImmutable $reportedAt): self
    {
        $this->reportedAt = $reportedAt;

        return $this;
    }

    public function getSources(): array
    {
        return $this->sources;
    }

    public function getCveUrl(): ?string
    {
        return null === $this->cve ? null : sprintf(self::CVE_RECORD_URL_PATTERN, $this->cve);
    }

    /**
     * The advisory's own page at Packagist, which issues the PKSA id. Null for
     * advisories recorded under another issuer's id.
     */
    public function getAdvisoryUrl(): ?string
    {
        return str_starts_with((string) $this->advisoryId, 'PKSA-')
            ? sprintf(self::PACKAGIST_ADVISORY_URL_PATTERN, $this->advisoryId)
            : null;
    }

    public function getSourceLinks(): array
    {
        $links = [];

        foreach ($this->getSources() as $source) {
            $links[] = match (true) {
                'GitHub' === $source['name'] => sprintf(self::GITHUB_ADVISORY_URL_PATTERN, $source['remoteId']),
                'FriendsOfPHP/security-advisories' === $source['name'] => sprintf(self::FRIENDS_OF_PHP_ADVISORY_URL_PATTERN, $source['remoteId']),
                // Drupal names its sources after the advisory title, never the provider, so match on the id.
                str_starts_with($source['remoteId'], 'SA-') => sprintf(self::DRUPAL_ADVISORY_URL_PATTERN, strtolower($source['remoteId'])),
                default => $source['name'].' / '.$source['remoteId'],
            };
        }

        return $links;
    }

    public function setSources(array $sources): self
    {
        $this->sources = $sources;

        return $this;
    }

    /**
     * @return Collection<int, PackageVersion>
     */
    public function getPackageVersions(): Collection
    {
        return $this->packageVersions;
    }

    public function addPackageVersion(PackageVersion $packageVersion): self
    {
        if (null === $this->package) {
            $packageVersion->getPackage()->addAdvisory($this);
        } else {
            if ($this->package !== $packageVersion->getPackage()) {
                throw new \InvalidArgumentException('All packageVersions for an advisory must belong to the same package');
            }
        }

        if (!$this->packageVersions->contains($packageVersion)) {
            $this->packageVersions->add($packageVersion);
            $packageVersion->addAdvisory($this);
        }

        return $this;
    }

    public function removePackageVersion(PackageVersion $packageVersion): self
    {
        if ($this->packageVersions->removeElement($packageVersion)) {
            $packageVersion->removeAdvisory($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Site>
     */
    public function getSites(): Collection
    {
        $sites = [];
        foreach ($this->installations as $installation) {
            foreach ($installation->getSites() as $site) {
                $sites[$site->getId()->toRfc4122()] = $site;
            }
        }

        return new ArrayCollection(array_values($sites));
    }

    /**
     * The installations whose site has the advisory. Installation owns the relation.
     *
     * @return Collection<int, Installation>
     */
    public function getInstallations(): Collection
    {
        return $this->installations;
    }

    public function isFromDrupalOrg(): bool
    {
        return in_array(self::DRUPAL_SOURCE, array_column($this->sources, 'name'), true);
    }

    public function getPackage(): ?Package
    {
        return $this->package;
    }

    public function setPackage(?Package $package): self
    {
        $this->package = $package;

        return $this;
    }
}
