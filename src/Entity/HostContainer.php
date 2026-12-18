<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\HostContainerRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A Docker container on a server, from the containers result of harvester 2.x.
 *
 * Derived data: each containers result replaces all containers of its server.
 */
#[ORM\Entity(repositoryClass: HostContainerRepository::class)]
#[ORM\Index(name: 'finding_idx', columns: ['finding'])]
class HostContainer extends AbstractBaseEntity implements \Stringable
{
    /**
     * The container restarts again and again.
     */
    public const string RESTART_LOOP = 'restart_loop';

    /**
     * The dir of the compose project is gone from the host.
     */
    public const string GHOST = 'ghost';

    /**
     * A container of a release of a site that is not the current release.
     */
    public const string OLD_RELEASE = 'old_release';

    /**
     * A compose project that the dir ran as before: the dir now runs as another project.
     */
    public const string LEFTOVER = 'leftover';

    /**
     * A container of the current compose project in a dir, for a service that
     * the compose file no longer has. "docker compose up --remove-orphans" removes it.
     */
    public const string ORPHAN = 'orphan';

    /**
     * A compose project in a dir that is not an installation, and not a service
     * of the host in HOST_SERVICES.
     */
    public const string NO_INSTALLATION = 'no_installation';

    /**
     * A container that compose does not manage, e.g. from "docker run".
     */
    public const string UNMANAGED = 'unmanaged';

    /**
     * The image has no tag, because the tag now points to a newer image.
     */
    public const string UNTAGGED_IMAGE = 'untagged_image';

    /**
     * The findings, from the most severe to the least severe.
     */
    public const array FINDINGS = [
        'Restart loop' => self::RESTART_LOOP,
        'Ghost' => self::GHOST,
        'Old release' => self::OLD_RELEASE,
        'Old project' => self::LEFTOVER,
        'Orphan' => self::ORPHAN,
        'No installation' => self::NO_INSTALLATION,
        'Not compose' => self::UNMANAGED,
        'Untagged image' => self::UNTAGGED_IMAGE,
    ];

    /**
     * The services of the host, by compose project: the standard hosting stack
     * and the observability stack. They are not installations, but they have no
     * "No installation" finding. Each other container without an installation has it.
     */
    public const array HOST_SERVICES = [
        // Standard hosting stack.
        'traefik' => ['traefik', 'socket-proxy'],
        // Observability stack.
        'node-exporter' => ['node-exporter', 'nginx'],
        'obs-alloy' => ['alloy'],
        'postfix-exporter' => ['postfix-exporter', 'nginx'],
        'gpu-exporter' => ['gpu-exporter', 'nginx'],
    ];

    #[ORM\ManyToOne(targetEntity: Server::class, inversedBy: 'hostContainers')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Server $server;

    #[ORM\ManyToOne(targetEntity: DetectionResult::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private DetectionResult $detectionResult;

    /**
     * The installation in the working dir of the compose project.
     */
    #[ORM\ManyToOne(targetEntity: Installation::class, inversedBy: 'hostContainers')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Installation $installation = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $image = '';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $imageTags = [];

    #[ORM\Column(type: Types::STRING, length: 50)]
    private string $state = '';

    #[ORM\Column(type: Types::INTEGER)]
    private int $exitCode = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $restartCount = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $containerCreatedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $composeProject = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $composeService = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $workingDir = null;

    /**
     * The most severe finding, one of FINDINGS. Null when the container has no finding.
     */
    #[ORM\Column(type: Types::STRING, length: 50, nullable: true)]
    private ?string $finding = null;

    #[\Override]
    public function __toString(): string
    {
        return $this->name;
    }

    public function getServer(): Server
    {
        return $this->server;
    }

    public function setServer(Server $server): self
    {
        $this->server = $server;

        return $this;
    }

    public function getDetectionResult(): DetectionResult
    {
        return $this->detectionResult;
    }

    public function setDetectionResult(DetectionResult $detectionResult): self
    {
        $this->detectionResult = $detectionResult;

        return $this;
    }

    public function getInstallation(): ?Installation
    {
        return $this->installation;
    }

    public function setInstallation(?Installation $installation): self
    {
        $this->installation = $installation;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getImage(): string
    {
        return $this->image;
    }

    public function setImage(string $image): self
    {
        $this->image = $image;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getImageTags(): array
    {
        return $this->imageTags;
    }

    /**
     * @param list<string> $imageTags
     */
    public function setImageTags(array $imageTags): self
    {
        $this->imageTags = $imageTags;

        return $this;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): self
    {
        $this->state = $state;

        return $this;
    }

    public function getExitCode(): int
    {
        return $this->exitCode;
    }

    public function setExitCode(int $exitCode): self
    {
        $this->exitCode = $exitCode;

        return $this;
    }

    public function getRestartCount(): int
    {
        return $this->restartCount;
    }

    public function setRestartCount(int $restartCount): self
    {
        $this->restartCount = $restartCount;

        return $this;
    }

    public function getContainerCreatedAt(): ?\DateTimeImmutable
    {
        return $this->containerCreatedAt;
    }

    public function setContainerCreatedAt(?\DateTimeImmutable $containerCreatedAt): self
    {
        $this->containerCreatedAt = $containerCreatedAt;

        return $this;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(?\DateTimeImmutable $startedAt): self
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function getComposeProject(): ?string
    {
        return $this->composeProject;
    }

    public function setComposeProject(?string $composeProject): self
    {
        $this->composeProject = $composeProject;

        return $this;
    }

    public function getComposeService(): ?string
    {
        return $this->composeService;
    }

    public function setComposeService(?string $composeService): self
    {
        $this->composeService = $composeService;

        return $this;
    }

    public function getWorkingDir(): ?string
    {
        return $this->workingDir;
    }

    public function setWorkingDir(?string $workingDir): self
    {
        $this->workingDir = $workingDir;

        return $this;
    }

    public function getFinding(): ?string
    {
        return $this->finding;
    }

    /**
     * Whether the container is a service of the host, in HOST_SERVICES.
     */
    public function isHostService(): bool
    {
        return null !== $this->composeProject
            && in_array($this->composeService, self::HOST_SERVICES[$this->composeProject] ?? [], true);
    }

    /**
     * The label of the finding in FINDINGS. Null when the container has no finding.
     */
    public function getFindingLabel(): ?string
    {
        $label = array_search($this->finding, self::FINDINGS, true);

        return false === $label ? null : $label;
    }

    /**
     * True when the finding needs action. An untagged image alone needs no
     * action: it is normal until the next deploy. HostContainerRepository::countWithFindings() uses the same rule.
     */
    public function needsAction(): bool
    {
        return null !== $this->finding && self::UNTAGGED_IMAGE !== $this->finding;
    }

    public function setFinding(?string $finding): self
    {
        $this->finding = $finding;

        return $this;
    }
}
