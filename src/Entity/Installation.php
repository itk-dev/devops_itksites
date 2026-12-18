<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\InstallationRepository;
use App\Types\FrameworkTypes;
use App\Types\SiteType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: InstallationRepository::class)]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride('server', [
        'joinColumns' => new ORM\JoinColumn(
            nullable: false, onDelete: 'CASCADE'
        )],
        inversedBy: 'installations',
    ),
])]
#[ORM\UniqueConstraint(name: 'server_rootdir_idx', fields: ['server', 'rootDir'])]
class Installation extends AbstractHandlerResult implements \Stringable
{
    #[ORM\OneToMany(targetEntity: Site::class, mappedBy: 'installation')]
    private Collection $sites;

    #[ORM\Column(type: Types::STRING, length: 10, nullable: true)]
    #[Groups(['export'])]
    private ?string $type = 'unknown';

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Groups(['export'])]
    private ?string $phpVersion = 'unknown';

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Groups(['export'])]
    private ?string $composerVersion = 'unknown';

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Groups(['export'])]
    private ?string $frameworkVersion = FrameworkTypes::UNKNOWN;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['export'])]
    private bool $lts = false;

    #[ORM\Column(type: Types::STRING, length: 30)]
    #[Groups(['export'])]
    private string $eol = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $gitChanges = '';

    #[ORM\Column(type: Types::INTEGER)]
    private int $gitChangesCount = 0;

    #[ORM\Column(length: 10)]
    private ?string $gitClonedScheme = '';

    #[ORM\ManyToMany(targetEntity: PackageVersion::class, inversedBy: 'installations', cascade: ['persist'])]
    private Collection $packageVersions;

    /**
     * The advisories of the site: the ones that its composer audit reports, so
     * the ignores of the project apply. A new drupal.org advisory is added
     * before the next audit, which then decides.
     */
    #[ORM\ManyToMany(targetEntity: Advisory::class, inversedBy: 'installations')]
    private Collection $advisories;

    #[ORM\ManyToMany(targetEntity: ModuleVersion::class, inversedBy: 'installations', cascade: ['persist'])]
    private Collection $moduleVersions;

    #[ORM\ManyToMany(targetEntity: DockerImageTag::class, inversedBy: 'installations', cascade: ['persist'])]
    private Collection $dockerImageTags;

    #[ORM\ManyToOne(cascade: ['persist'], inversedBy: 'installations')]
    private ?GitTag $gitTag = null;

    /** @var Collection<int, TraefikRouter> */
    #[ORM\OneToMany(targetEntity: TraefikRouter::class, mappedBy: 'installation')]
    #[ORM\OrderBy(['name' => \SortDirection::Ascending])]
    private Collection $traefikRouters;

    /** @var Collection<int, HostContainer> */
    #[ORM\OneToMany(targetEntity: HostContainer::class, mappedBy: 'installation')]
    #[ORM\OrderBy(['name' => \SortDirection::Ascending])]
    private Collection $hostContainers;

    public function __construct()
    {
        $this->sites = new ArrayCollection();
        $this->packageVersions = new ArrayCollection();
        $this->advisories = new ArrayCollection();
        $this->moduleVersions = new ArrayCollection();
        $this->dockerImageTags = new ArrayCollection();
        $this->traefikRouters = new ArrayCollection();
        $this->hostContainers = new ArrayCollection();
    }

    /**
     * @return Collection<int, TraefikRouter>
     */
    public function getTraefikRouters(): Collection
    {
        return $this->traefikRouters;
    }

    /**
     * The Docker containers of the compose projects in the dir of the installation.
     *
     * @return Collection<int, HostContainer>
     */
    public function getHostContainers(): Collection
    {
        return $this->hostContainers;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->getServer().$this->getRootDir();
    }

    /**
     * @return Collection<int, Site>
     */
    public function getSites(): Collection
    {
        return $this->sites;
    }

    public function addSite(Site $site): self
    {
        if (!$this->sites->contains($site)) {
            $this->sites[] = $site;
            $site->setInstallation($this);
        }

        return $this;
    }

    public function removeSite(Site $site): self
    {
        $this->sites->removeElement($site);

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getPhpVersion(): ?string
    {
        return $this->phpVersion;
    }

    /**
     * The PHP version from the php or symfony results, e.g. "8.4.28", or null
     * when no result has sent one.
     */
    public function getKnownPhpVersion(): ?string
    {
        return in_array($this->phpVersion, [null, '', 'unknown'], true) ? null : $this->phpVersion;
    }

    /**
     * The containers of the installation serve its docker sites, so a known
     * version also replaces the version of these sites. That version comes
     * from the image name and has no patch level.
     */
    public function setPhpVersion(?string $phpVersion): self
    {
        $this->phpVersion = $phpVersion;

        $known = $this->getKnownPhpVersion();
        if (null !== $known) {
            foreach ($this->sites as $site) {
                if (SiteType::DOCKER === $site->getType()) {
                    $site->setPhpVersion($known);
                }
            }
        }

        return $this;
    }

    public function getComposerVersion(): ?string
    {
        return $this->composerVersion;
    }

    public function setComposerVersion(string|float|null $composerVersion): self
    {
        if (is_float($composerVersion)) {
            $composerVersion = (string) $composerVersion;
        }
        $this->composerVersion = $composerVersion;

        return $this;
    }

    public function getFrameworkVersion(): ?string
    {
        return $this->frameworkVersion;
    }

    public function setFrameworkVersion(?string $frameworkVersion): self
    {
        $this->frameworkVersion = $frameworkVersion;

        return $this;
    }

    public function getDomain(): ?string
    {
        if ($this->sites->count() > 0) {
            return $this->sites->first()->getPrimaryDomain();
        }

        return null;
    }

    public function isLts(): ?bool
    {
        return $this->lts;
    }

    public function setLts(bool $lts): self
    {
        $this->lts = $lts;

        return $this;
    }

    public function getEol(): ?string
    {
        return $this->eol;
    }

    public function setEol(string $eol): self
    {
        $this->eol = $eol;

        return $this;
    }

    /**
     * @return Collection<int, Advisory>
     */
    public function getAdvisories(): Collection
    {
        return $this->advisories;
    }

    public function addAdvisory(Advisory $advisory): self
    {
        if (!$this->advisories->contains($advisory)) {
            $this->advisories->add($advisory);
            $advisory->getInstallations()->add($this);
        }

        return $this;
    }

    /**
     * @param iterable<Advisory> $advisories
     */
    public function setAdvisories(iterable $advisories): self
    {
        $new = [];
        foreach ($advisories as $advisory) {
            $new[spl_object_id($advisory)] = $advisory;
        }
        foreach ($this->advisories->toArray() as $advisory) {
            if (!isset($new[spl_object_id($advisory)])) {
                $this->advisories->removeElement($advisory);
                $advisory->getInstallations()->removeElement($this);
            }
        }
        foreach ($new as $advisory) {
            if (!$this->advisories->contains($advisory)) {
                $this->advisories->add($advisory);
                $advisory->getInstallations()->add($this);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PackageVersion>
     */
    public function getPackageVersions(): Collection
    {
        return $this->packageVersions;
    }

    public function setPackageVersions(Collection $newPackageVersions): self
    {
        foreach ($this->packageVersions as $packageVersion) {
            if (!$newPackageVersions->contains($packageVersion)) {
                $packageVersion->removeInstallation($this);
                $this->packageVersions->removeElement($packageVersion);
            }
        }

        foreach ($newPackageVersions as $newPackageVersion) {
            $this->addPackageVersion($newPackageVersion);
        }

        return $this;
    }

    public function setModuleVersions(Collection $newModuleVersions): self
    {
        foreach ($this->moduleVersions as $moduleVersion) {
            if (!$newModuleVersions->contains($moduleVersion)) {
                $moduleVersion->removeInstallation($this);
                $this->moduleVersions->removeElement($moduleVersion);
            }
        }

        foreach ($newModuleVersions as $newModuleVersion) {
            $this->addModuleVersion($newModuleVersion);
        }

        return $this;
    }

    public function setDockerImageTags(Collection $newDockerImageTags): self
    {
        foreach ($this->dockerImageTags as $dockerImageTag) {
            if (!$newDockerImageTags->contains($dockerImageTag)) {
                $dockerImageTag->removeInstallation($this);
                $this->dockerImageTags->removeElement($dockerImageTag);
            }
        }

        foreach ($newDockerImageTags as $newDockerImageTag) {
            $this->addDockerImageTag($newDockerImageTag);
        }

        return $this;
    }

    public function addPackageVersion(PackageVersion $packageVersion): self
    {
        if (!$this->packageVersions->contains($packageVersion)) {
            $this->packageVersions[] = $packageVersion;
            $packageVersion->addInstallation($this);
        }

        return $this;
    }

    public function removePackageVersion(PackageVersion $packageVersion): self
    {
        if ($this->packageVersions->removeElement($packageVersion)) {
            $packageVersion->removeInstallation($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, ModuleVersion>
     */
    public function getModuleVersions(): Collection
    {
        return $this->moduleVersions;
    }

    public function addModuleVersion(ModuleVersion $moduleVersion): self
    {
        if (!$this->moduleVersions->contains($moduleVersion)) {
            $this->moduleVersions[] = $moduleVersion;
            $moduleVersion->addInstallation($this);
        }

        return $this;
    }

    public function removeModuleVersion(ModuleVersion $moduleVersion): self
    {
        if ($this->moduleVersions->removeElement($moduleVersion)) {
            $moduleVersion->removeInstallation($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, DockerImageTag>
     */
    public function getDockerImageTags(): Collection
    {
        return $this->dockerImageTags;
    }

    public function addDockerImageTag(DockerImageTag $dockerImageTag): self
    {
        if (!$this->dockerImageTags->contains($dockerImageTag)) {
            $this->dockerImageTags[] = $dockerImageTag;
            $dockerImageTag->addInstallation($this);
        }

        return $this;
    }

    public function removeDockerImageTag(DockerImageTag $dockerImageTag): self
    {
        if ($this->dockerImageTags->removeElement($dockerImageTag)) {
            $dockerImageTag->removeInstallation($this);
        }

        return $this;
    }

    public function getGitChanges(): string
    {
        return $this->gitChanges;
    }

    public function setGitChanges(string $gitChanges): self
    {
        $this->gitChanges = $gitChanges;

        return $this;
    }

    public function getGitChangesCount(): int
    {
        return $this->gitChangesCount;
    }

    public function setGitChangesCount(int $gitChangesCount): self
    {
        $this->gitChangesCount = $gitChangesCount;

        return $this;
    }

    public function getGitClonedScheme(): ?string
    {
        return $this->gitClonedScheme;
    }

    public function setGitClonedScheme(?string $gitClonedScheme): self
    {
        $this->gitClonedScheme = $gitClonedScheme;

        return $this;
    }

    public function getGitTag(): ?GitTag
    {
        return $this->gitTag;
    }

    public function setGitTag(?GitTag $gitTag): self
    {
        $this->gitTag = $gitTag;

        return $this;
    }
}
