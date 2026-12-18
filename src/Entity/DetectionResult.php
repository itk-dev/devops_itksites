<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Repository\DetectionResultRepository;
use App\Types\DetectionType;
use App\Utils\RootDirNormalizer;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    operations: [
        new Post(
            security: "is_granted('ROLE_SERVER')",
            status: 202,
            output: false,
            messenger: true,
            openapi: new Operation(
                summary: 'Submit a detection result for async processing',
                description: 'Accepts a detection result from the server harvester and queues it for asynchronous processing. The result is deduplicated by content hash — identical submissions update the last contact timestamp without triggering reprocessing. Returns 202 Accepted with an empty body.',
                responses: [
                    '202' => new Response(
                        description: 'Detection result accepted for processing',
                    ),
                    '400' => new Response(
                        description: 'Invalid input — malformed request body',
                    ),
                    '401' => new Response(
                        description: 'Unauthorized — missing or invalid API key. The Authorization header must use the format: Apikey {key}',
                    ),
                    '403' => new Response(
                        description: 'Forbidden — the authenticated server does not have the required ROLE_SERVER role',
                    ),
                    '422' => new Response(
                        description: 'Validation error — one or more fields failed constraint validation',
                    ),
                ],
            ),
        ),
    ],
    denormalizationContext: ['groups' => ['write']],
)]
#[ORM\Entity(repositoryClass: DetectionResultRepository::class)]
#[ORM\UniqueConstraint(name: 'server_hash_idx', fields: ['server', 'hash'])]
#[ORM\Index(name: 'type_idx', columns: ['type'])]
class DetectionResult extends AbstractBaseEntity implements \Stringable
{
    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Groups(['write'])]
    #[ApiProperty(
        description: 'The type of detection result, determines which handler processes the data',
        example: DetectionType::NGINX,
        schema: ['enum' => [DetectionType::COMPOSER, DetectionType::CONTAINERS, DetectionType::DIRECTORY, DetectionType::DOCKER, DetectionType::DRUPAL, DetectionType::GIT, DetectionType::NGINX, DetectionType::PHP, DetectionType::SYMFONY, DetectionType::TRAEFIK]],
    )]
    private string $type = '';

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Groups(['write'])]
    #[ApiProperty(
        description: 'Absolute path to the root directory of the detected installation on the server',
        example: '/data/www/example-site/htdocs',
    )]
    private string $rootDir = '';

    #[ORM\ManyToOne(targetEntity: Server::class, inversedBy: 'detectionResults')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Server $server;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['write'])]
    #[ApiProperty(
        description: 'JSON-encoded payload from the server harvester containing the detection details. Structure varies by type.',
        example: '{"packages":{"symfony/framework-bundle":{"version":"7.2.1"}}}',
    )]
    private string $data = '';

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Groups(['write'])]
    #[ApiProperty(
        description: 'Version of the harvester that sent the result. Absent in results from the TypeScript harvester.',
        example: '1.0.0',
    )]
    private ?string $harvesterVersion = null;

    /** @var list<array<string, mixed>> */
    #[ORM\Column(type: Types::JSON)]
    #[Groups(['write'])]
    #[ApiProperty(
        description: 'What failed while collecting this finding. Each error has a source and message, and optionally container, command and exitCode.',
        example: [['source' => 'composer', 'message' => 'composer: not found', 'container' => 'phpfpm', 'command' => 'composer audit --format=json', 'exitCode' => 127]],
    )]
    private array $errors = [];

    /** @var list<array<string, mixed>> */
    #[ORM\Column(type: Types::JSON)]
    #[Groups(['write'])]
    #[ApiProperty(
        description: 'What looked wrong about this finding without stopping its collection. Each warning has a source and message.',
        example: [['source' => 'docker', 'message' => 'No service of the Compose site has a container']],
    )]
    private array $warnings = [];

    /**
     * Why parts of the result could not be processed, e.g. advisories that were skipped. Set by ITKsites, not the harvester.
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $processingErrors = [];

    /**
     * When a handler last processed the result. Null when no handler supports its type and format yet.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $processedAt = null;

    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    private string $hash;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $lastContact;

    #[\Override]
    public function __toString(): string
    {
        return '['.$this->type.'] '.$this->server.$this->rootDir.' @ '.$this->lastContact->format(DATE_ATOM);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getRootDir(): string
    {
        return $this->rootDir;
    }

    public function setRootDir(string $rootDir): self
    {
        $this->rootDir = RootDirNormalizer::normalize($rootDir);

        return $this;
    }

    public function getServer(): Server
    {
        return $this->server;
    }

    public function setServer(?Server $server): self
    {
        $this->server = $server;

        return $this;
    }

    public function getData(): string
    {
        return $this->data;
    }

    public function getPrettyData(): string
    {
        try {
            $json = json_decode($this->data, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->data;
        }

        return json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function setData(string $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function getHarvesterVersion(): ?string
    {
        return $this->harvesterVersion;
    }

    public function setHarvesterVersion(?string $harvesterVersion): self
    {
        $this->harvesterVersion = $harvesterVersion;

        return $this;
    }

    /** @return list<array<string, mixed>> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /** @param list<array<string, mixed>> $errors */
    public function setErrors(array $errors): self
    {
        $this->errors = $errors;

        return $this;
    }

    /** @return list<array<string, mixed>> */
    public function getWarnings(): array
    {
        return $this->warnings;
    }

    /** @param list<array<string, mixed>> $warnings */
    public function setWarnings(array $warnings): self
    {
        $this->warnings = $warnings;

        return $this;
    }

    /** @return list<string> */
    public function getProcessingErrors(): array
    {
        return $this->processingErrors;
    }

    /** @param list<string> $processingErrors */
    public function setProcessingErrors(array $processingErrors): self
    {
        $this->processingErrors = $processingErrors;

        return $this;
    }

    public function addProcessingError(string $processingError): self
    {
        $this->processingErrors[] = $processingError;

        return $this;
    }

    /**
     * The major version of the harvester. Results without a version come from the TypeScript harvester, which sends the 1.x format.
     */
    public function getHarvesterMajorVersion(): int
    {
        return null === $this->harvesterVersion ? 1 : (int) $this->harvesterVersion;
    }

    public function getProcessedAt(): ?\DateTimeImmutable
    {
        return $this->processedAt;
    }

    public function setProcessedAt(?\DateTimeImmutable $processedAt): self
    {
        $this->processedAt = $processedAt;

        return $this;
    }

    public function getHash(): ?string
    {
        return $this->hash;
    }

    public function generateHash(): self
    {
        $this->hash = sha1($this->server->getId().$this->type.$this->rootDir.$this->data);

        return $this;
    }

    public function getLastContact(): ?\DateTimeImmutable
    {
        return $this->lastContact;
    }

    public function setLastContact(?\DateTimeImmutable $lastContact = null): self
    {
        $this->lastContact = $lastContact ?? new \DateTimeImmutable();

        return $this;
    }
}
