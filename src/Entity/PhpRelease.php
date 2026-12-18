<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PhpReleaseRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The releases of one PHP branch, e.g. "8.4", from php.net.
 *
 * app:php:check-releases updates the rows, so the data can be rebuilt.
 */
#[ORM\Entity(repositoryClass: PhpReleaseRepository::class)]
class PhpRelease extends AbstractBaseEntity
{
    public const string UNSUPPORTED = 'unsupported';
    public const string INSECURE = 'insecure';
    public const string OUTDATED = 'outdated';

    /**
     * The newest release of the branch. Null for a branch without support:
     * its versions are unsupported, so the releases are not fetched.
     */
    #[ORM\Column(type: Types::STRING, length: 20, nullable: true)]
    private ?string $latestVersion = null;

    /**
     * The newest release of the branch with the php.net "security" tag.
     */
    #[ORM\Column(type: Types::STRING, length: 20, nullable: true)]
    private ?string $latestSecurityVersion = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $securitySupportEnd;

    public function __construct(
        #[ORM\Column(type: Types::STRING, length: 10, unique: true)]
        private string $branch,
    ) {
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->branch;
    }

    /**
     * The branch of a version, e.g. "8.4" for "8.4.29".
     */
    public static function branchOf(string $version): string
    {
        return implode('.', array_slice(explode('.', $version), 0, 2));
    }

    /**
     * The status of $version, a version of this branch, or null when it is the
     * newest release. A version without a patch level, e.g. "8.4" from an image
     * name, can only be unsupported.
     */
    public function status(string $version, \DateTimeImmutable $now = new \DateTimeImmutable()): ?string
    {
        if ($this->securitySupportEnd < $now) {
            return self::UNSUPPORTED;
        }
        if (substr_count($version, '.') < 2) {
            return null;
        }
        if (null !== $this->latestSecurityVersion && version_compare($version, $this->latestSecurityVersion, '<')) {
            return self::INSECURE;
        }
        if (null !== $this->latestVersion && version_compare($version, $this->latestVersion, '<')) {
            return self::OUTDATED;
        }

        return null;
    }

    public function getBranch(): string
    {
        return $this->branch;
    }

    public function getLatestVersion(): ?string
    {
        return $this->latestVersion;
    }

    public function getLatestSecurityVersion(): ?string
    {
        return $this->latestSecurityVersion;
    }

    public function setReleases(?string $latestVersion, ?string $latestSecurityVersion): self
    {
        $this->latestVersion = $latestVersion;
        $this->latestSecurityVersion = $latestSecurityVersion;

        return $this;
    }

    public function getSecuritySupportEnd(): \DateTimeImmutable
    {
        return $this->securitySupportEnd;
    }

    public function setSecuritySupportEnd(\DateTimeImmutable $securitySupportEnd): self
    {
        $this->securitySupportEnd = $securitySupportEnd;

        return $this;
    }
}
