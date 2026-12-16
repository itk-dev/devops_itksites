<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\StatsSnapshotRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The dashboard numbers of one day, for the trends on the dashboard.
 *
 * The metrics are a JSON map, so a new metric needs no migration. The data
 * cannot be rebuilt from detection results, so the table is not derived data.
 *
 * @see \App\Service\DashboardStats::metrics()
 */
#[ORM\Entity(repositoryClass: StatsSnapshotRepository::class)]
class StatsSnapshot extends AbstractBaseEntity
{
    /**
     * @var array<string, int>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $metrics = [];

    public function __construct(
        #[ORM\Column(type: Types::DATE_IMMUTABLE, unique: true)]
        private \DateTimeImmutable $day,
    ) {
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->day->format('Y-m-d');
    }

    public function getDay(): \DateTimeImmutable
    {
        return $this->day;
    }

    /**
     * @return array<string, int>
     */
    public function getMetrics(): array
    {
        return $this->metrics;
    }

    /**
     * @param array<string, int> $metrics
     */
    public function setMetrics(array $metrics): self
    {
        $this->metrics = $metrics;

        return $this;
    }
}
