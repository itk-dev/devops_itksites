<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Repository\ServerRepository;
use App\Trait\ApiKeyEntityTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    normalizationContext: ['groups' => ['export']],
    security: "is_granted('ROLE_USER')",
)]
#[GetCollection()]
#[ORM\Entity(repositoryClass: ServerRepository::class)]
class Server extends AbstractBaseEntity implements UserInterface, \Stringable
{
    use ApiKeyEntityTrait;

    private const array ROLES = ['ROLE_USER', 'ROLE_SERVER'];

    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    #[Groups(['export'])]
    #[SerializedName('Name')]
    private string $name = '';

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $hostingProviderName = null;

    #[ORM\Column(type: Types::STRING, length: 15, nullable: true)]
    #[Assert\Ip]
    private ?string $internalIp = null;

    #[ORM\Column(type: Types::STRING, length: 15, nullable: true)]
    #[Assert\Ip]
    private ?string $externalIp = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $aarhusSsl = false;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $letsEncryptSsl = false;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $veeam = false;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $azureBackup = false;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $monitoring = false;

    #[ORM\Column(type: Types::STRING, length: 5, nullable: true)]
    private ?string $databaseVersion = null;

    #[ORM\Column(type: Types::STRING, length: 15)]
    private string $system;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $note = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $serviceDeskTicket = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $usedFor = null;

    #[ORM\OneToMany(targetEntity: DetectionResult::class, mappedBy: 'server', cascade: ['persist'], orphanRemoval: true)]
    private Collection $detectionResults;

    #[ORM\Column(type: Types::STRING, length: 25)]
    private string $hostingProvider;

    #[ORM\OneToMany(targetEntity: Installation::class, mappedBy: 'server', cascade: ['persist'], orphanRemoval: true)]
    private Collection $installations;

    #[ORM\Column(type: Types::STRING, length: 10)]
    private string $type;

    /** @var Collection<int, TraefikRouter> */
    #[ORM\OneToMany(targetEntity: TraefikRouter::class, mappedBy: 'server')]
    #[ORM\OrderBy(['name' => \SortDirection::Ascending])]
    private Collection $traefikRouters;

    /** @var Collection<int, HostContainer> */
    #[ORM\OneToMany(targetEntity: HostContainer::class, mappedBy: 'server')]
    #[ORM\OrderBy(['name' => \SortDirection::Ascending])]
    private Collection $hostContainers;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastContactAt = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $harvesterVersion = null;

    /**
     * @throws \Exception
     */
    public function __construct()
    {
        $this->setApiKey($this->generateApiKey());
        $this->detectionResults = new ArrayCollection();
        $this->installations = new ArrayCollection();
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
     * @return Collection<int, HostContainer>
     */
    public function getHostContainers(): Collection
    {
        return $this->hostContainers;
    }

    #[\Override]
    public function __toString(): string
    {
        return (string) $this->getName();
    }

    public function getRoles(): array
    {
        return self::ROLES;
    }

    public function getUserIdentifier(): string
    {
        return $this->getApiKey();
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getHostingProviderName(): ?string
    {
        return $this->hostingProviderName;
    }

    public function setHostingProviderName(?string $hostingProviderName): self
    {
        $this->hostingProviderName = $hostingProviderName;

        return $this;
    }

    public function getInternalIp(): ?string
    {
        return $this->internalIp;
    }

    public function setInternalIp(?string $internalIp): self
    {
        $this->internalIp = $internalIp;

        return $this;
    }

    public function getExternalIp(): ?string
    {
        return $this->externalIp;
    }

    public function setExternalIp(?string $externalIp): self
    {
        $this->externalIp = $externalIp;

        return $this;
    }

    public function getVeeam(): ?bool
    {
        return $this->veeam;
    }

    public function setVeeam(bool $veeam): self
    {
        $this->veeam = $veeam;

        return $this;
    }

    public function getAzureBackup(): ?bool
    {
        return $this->azureBackup;
    }

    public function setAzureBackup(bool $azureBackup): self
    {
        $this->azureBackup = $azureBackup;

        return $this;
    }

    public function getMonitoring(): ?bool
    {
        return $this->monitoring;
    }

    public function setMonitoring(bool $monitoring): self
    {
        $this->monitoring = $monitoring;

        return $this;
    }

    public function getDatabaseVersion(): ?string
    {
        return $this->databaseVersion;
    }

    public function setDatabaseVersion(?string $databaseVersion): self
    {
        $this->databaseVersion = $databaseVersion;

        return $this;
    }

    public function getSystem(): ?string
    {
        return $this->system;
    }

    public function setSystem(string $system): self
    {
        $this->system = $system;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): self
    {
        $this->note = $note;

        return $this;
    }

    public function getServiceDeskTicket(): ?string
    {
        return $this->serviceDeskTicket;
    }

    public function setServiceDeskTicket(string $serviceDeskTicket): self
    {
        $this->serviceDeskTicket = $serviceDeskTicket;

        return $this;
    }

    public function getUsedFor(): ?string
    {
        return $this->usedFor;
    }

    public function setUsedFor(?string $usedFor): self
    {
        $this->usedFor = $usedFor;

        return $this;
    }

    /**
     * @return Collection<int, DetectionResult>
     */
    public function getDetectionResults(): Collection
    {
        return $this->detectionResults;
    }

    public function addDetectionResult(DetectionResult $detectionResult): self
    {
        if (!$this->detectionResults->contains($detectionResult)) {
            $this->detectionResults[] = $detectionResult;
            $detectionResult->setServer($this);
        }

        return $this;
    }

    public function removeDetectionResult(DetectionResult $detectionResult): self
    {
        if ($this->detectionResults->removeElement($detectionResult)) {
            // set the owning side to null (unless already changed)
            if ($detectionResult->getServer() === $this) {
                $detectionResult->setServer(null);
            }
        }

        return $this;
    }

    public function getAarhusSsl(): ?bool
    {
        return $this->aarhusSsl;
    }

    public function setAarhusSsl(bool $aarhusSsl): self
    {
        $this->aarhusSsl = $aarhusSsl;

        return $this;
    }

    public function getLetsEncryptSsl(): ?bool
    {
        return $this->letsEncryptSsl;
    }

    public function setLetsEncryptSsl(bool $letsEncryptSsl): self
    {
        $this->letsEncryptSsl = $letsEncryptSsl;

        return $this;
    }

    public function getHostingProvider(): ?string
    {
        return $this->hostingProvider;
    }

    public function setHostingProvider(string $hostingProvider): self
    {
        $this->hostingProvider = $hostingProvider;

        return $this;
    }

    /**
     * @return Collection<int, Installation>
     */
    public function getInstallations(): Collection
    {
        return $this->installations;
    }

    public function setInstallations(Collection $collection): self
    {
        $this->installations->clear();

        foreach ($collection as $item) {
            $this->installations->add($item);
        }

        return $this;
    }

    public function addInstallation(Installation $installation): self
    {
        if (!$this->installations->contains($installation)) {
            $this->installations[] = $installation;
            $installation->setServer($this);
        }

        return $this;
    }

    public function removeInstallation(Installation $installation): self
    {
        if ($this->installations->removeElement($installation)) {
            // set the owning side to null (unless already changed)
            if ($installation->getServer() === $this) {
                $installation->setServer(null);
            }
        }

        return $this;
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

    public function getLastContactAt(): ?\DateTimeImmutable
    {
        return $this->lastContactAt;
    }

    public function getHarvesterVersion(): ?string
    {
        return $this->harvesterVersion;
    }

    /**
     * Keep the newest contact. Messages can arrive out of order, so an older contact changes nothing.
     */
    public function updateLastContactAt(\DateTimeImmutable $lastContactAt, ?string $harvesterVersion): static
    {
        if (null === $this->lastContactAt || $this->lastContactAt < $lastContactAt) {
            $this->lastContactAt = $lastContactAt;
            $this->harvesterVersion = $harvesterVersion;
        }

        return $this;
    }
}
