<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TraefikRouterRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A Traefik router on a server, from the traefik result of harvester 2.x.
 *
 * Derived data: each traefik result replaces all routers of its server.
 */
#[ORM\Entity(repositoryClass: TraefikRouterRepository::class)]
class TraefikRouter extends AbstractBaseEntity implements \Stringable
{
    /**
     * The entry points that the internet can reach.
     */
    public const array PUBLIC_ENTRY_POINTS = ['web', 'websecure'];

    #[ORM\ManyToOne(targetEntity: Server::class, inversedBy: 'traefikRouters')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Server $server;

    #[ORM\ManyToOne(targetEntity: DetectionResult::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private DetectionResult $detectionResult;

    /**
     * The installation that the router sends requests to. Null for the routers of the server itself.
     */
    #[ORM\ManyToOne(targetEntity: Installation::class, inversedBy: 'traefikRouters')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Installation $installation = null;

    /**
     * The container with the labels that define the router. Null when the router is linked by its service or host.
     */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $container = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\Column(type: Types::STRING, length: 50)]
    private string $provider = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $rule = '';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $hosts = [];

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $entryPoints = [];

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $middlewares = [];

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $service = null;

    #[ORM\Column(type: Types::STRING, length: 50)]
    private string $status = '';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $errors = [];

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $public = false;

    #[\Override]
    public function __toString(): string
    {
        return $this->name.'@'.$this->provider;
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

    public function getContainer(): ?string
    {
        return $this->container;
    }

    public function setContainer(?string $container): self
    {
        $this->container = $container;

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

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function setProvider(string $provider): self
    {
        $this->provider = $provider;

        return $this;
    }

    public function getRule(): string
    {
        return $this->rule;
    }

    public function setRule(string $rule): self
    {
        $this->rule = $rule;

        return $this;
    }

    /** @return list<string> */
    public function getHosts(): array
    {
        return $this->hosts;
    }

    /** @param list<string> $hosts */
    public function setHosts(array $hosts): self
    {
        $this->hosts = $hosts;

        return $this;
    }

    /** @return list<string> */
    public function getEntryPoints(): array
    {
        return $this->entryPoints;
    }

    /**
     * Also sets public: a router is public when it uses an entry point that the internet can reach.
     *
     * @param list<string> $entryPoints
     */
    public function setEntryPoints(array $entryPoints): self
    {
        $this->entryPoints = $entryPoints;
        $this->public = [] !== array_intersect($entryPoints, self::PUBLIC_ENTRY_POINTS);

        return $this;
    }

    /** @return list<string> */
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    /** @param list<string> $middlewares */
    public function setMiddlewares(array $middlewares): self
    {
        $this->middlewares = $middlewares;

        return $this;
    }

    public function getService(): ?string
    {
        return $this->service;
    }

    public function setService(?string $service): self
    {
        $this->service = $service;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    /** @return list<string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /** @param list<string> $errors */
    public function setErrors(array $errors): self
    {
        $this->errors = $errors;

        return $this;
    }

    public function isPublic(): bool
    {
        return $this->public;
    }
}
