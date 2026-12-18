<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GitRepo;
use App\Entity\PhpRelease;
use App\Entity\Server;
use App\Repository\AdvisoryRepository;
use App\Repository\DetectionResultRepository;
use App\Repository\DockerImageRepository;
use App\Repository\DomainRepository;
use App\Repository\GitRepoRepository;
use App\Repository\HostContainerRepository;
use App\Repository\InstallationRepository;
use App\Repository\PhpReleaseRepository;
use App\Repository\SecurityContractRepository;
use App\Repository\ServerRepository;
use App\Repository\SiteRepository;
use App\Repository\StatsSnapshotRepository;
use App\Types\SystemType;
use Symfony\Component\Uid\Ulid;

/**
 * The numbers on the admin dashboard.
 *
 * The queries are in the repositories. This class adds what is special to
 * the dashboard: the end of life dates, the ranking of the repositories and
 * the formatting. Each method costs a fixed number of queries, however many
 * sites we have.
 */
final readonly class DashboardStats
{
    /**
     * An end of life closer than this is a warning.
     */
    public const string SOON = '+6 months';

    /**
     * A server without harvester contact for longer than this is stale.
     */
    public const string STALE = '-48 hours';

    public function __construct(
        private AdvisoryRepository $advisoryRepository,
        private DetectionResultRepository $detectionResultRepository,
        private DockerImageRepository $dockerImageRepository,
        private DomainRepository $domainRepository,
        private GitRepoRepository $gitRepoRepository,
        private HostContainerRepository $hostContainerRepository,
        private InstallationRepository $installationRepository,
        private PhpReleaseRepository $phpReleaseRepository,
        private SecurityContractRepository $securityContractRepository,
        private ServerRepository $serverRepository,
        private SiteRepository $siteRepository,
        private StatsSnapshotRepository $statsSnapshotRepository,
    ) {
    }

    /**
     * @return array<string, int>
     */
    public function counts(): array
    {
        return [
            'servers' => $this->serverRepository->count(),
            'installations' => $this->installationRepository->count(),
            'sites' => $this->siteRepository->count(),
            'domains' => $this->domainRepository->count(),
            'advisories' => $this->advisoryRepository->count(),
        ];
    }

    /**
     * The numbers that a daily snapshot stores, for the trends.
     *
     * The keys are stored, so do not rename them. The dashboard template
     * holds the labels.
     *
     * @return array<string, int>
     */
    public function metrics(): array
    {
        $now = new \DateTimeImmutable();
        $ended = static fn (array $rows, string $count): int => array_sum(array_map(
            static fn (array $row): int => null !== $row['eol'] && $row['eol'] < $now ? $row[$count] : 0,
            $rows,
        ));

        return [
            'sitesWithAdvisories' => $this->sitesWithAdvisories(),
            'repositoriesToUpgrade' => count($this->repositoriesToUpgrade()),
            'drupalInsecureInstallations' => $this->drupalInsecureInstallations(),
            'abandonedPackageInstallations' => $this->abandonedPackageInstallations(),
            'sitesOnEndedPhp' => $ended($phpVersions = $this->phpVersions(), 'sites'),
            'sitesOnInsecurePhp' => array_sum(array_map(static fn (array $row): int => PhpRelease::INSECURE === $row['status'] ? $row['sites'] : 0, $phpVersions)),
            'serversOnEndedSystem' => $ended($this->serverSystems(), 'servers'),
            ...$this->counts(),
        ];
    }

    /**
     * Each metric over the last $days days, with the value of today from the
     * live numbers, and the change since the oldest snapshot in the last
     * $changeDays days. The change is null when no such snapshot exists.
     *
     * @return array<string, array{series: array<string, int>, now: int, change: ?int}>
     */
    public function trends(int $days = 90, int $changeDays = 30): array
    {
        $today = new \DateTimeImmutable('today');
        $changeSince = $today->modify(sprintf('-%d days', $changeDays))->format('Y-m-d');
        $snapshots = $this->statsSnapshotRepository->findSeriesSince($today->modify(sprintf('-%d days', $days)));

        $trends = [];
        foreach ($this->metrics() as $metric => $now) {
            $series = $snapshots[$metric] ?? [];
            $series[$today->format('Y-m-d')] = $now;

            $then = null;
            foreach ($series as $day => $value) {
                if ($day >= $changeSince) {
                    $then = $value;
                    break;
                }
            }

            $trends[$metric] = ['series' => $series, 'now' => $now, 'change' => count($series) > 1 && null !== $then ? $now - $then : null];
        }

        return $trends;
    }

    public function sitesWithAdvisories(): int
    {
        return $this->siteRepository->countWithAdvisories();
    }

    public function drupalInsecureInstallations(): int
    {
        return $this->installationRepository->countWithInsecureDrupalVersion();
    }

    public function abandonedPackageInstallations(): int
    {
        return $this->installationRepository->countWithAbandonedPackage();
    }

    public function advisoriesReportedSince(string $since): int
    {
        return $this->advisoryRepository->countReportedSince(new \DateTimeImmutable($since));
    }

    /**
     * The advisories reported in each of the last $months months, oldest
     * first, with zero for the months without any.
     *
     * @return array<string, int> Keyed by "YYYY-MM"
     */
    public function advisoriesPerMonth(int $months = 12): array
    {
        $first = new \DateTimeImmutable('first day of this month midnight')->modify(sprintf('-%d months', $months - 1));
        $perMonth = [];
        for ($month = $first; count($perMonth) < $months; $month = $month->modify('+1 month')) {
            $perMonth[$month->format('Y-m')] = 0;
        }

        return array_replace($perMonth, $this->advisoryRepository->countPerMonthSince($first));
    }

    /**
     * The number of sites on each PHP version, newest first, with the end of
     * security support of the version and its status from php.net.
     *
     * @return list<array{version: string, sites: int, eol: ?\DateTimeImmutable, status: ?string, release: ?PhpRelease}>
     */
    public function phpVersions(): array
    {
        $rows = [];
        foreach ($this->siteRepository->countByPhpVersion() as $version => $sites) {
            $release = $this->phpReleaseRepository->findForVersion((string) $version);
            $rows[] = [
                'version' => (string) $version,
                'sites' => $sites,
                'eol' => $release?->getSecuritySupportEnd(),
                'status' => $release?->status((string) $version),
                'release' => $release,
            ];
        }
        usort($rows, static fn (array $a, array $b): int => version_compare($b['version'], $a['version']));

        return $rows;
    }

    /**
     * The number of servers on each operating system, newest first, with the
     * end of support of the system.
     *
     * @return list<array{system: string, label: string, servers: int, eol: ?\DateTimeImmutable}>
     */
    public function serverSystems(): array
    {
        $rows = [];
        foreach ($this->serverRepository->countBySystem() as $system => $servers) {
            $rows[] = [
                'system' => $system,
                'label' => array_flip(SystemType::CHOICES)[$system] ?? $system,
                'servers' => $servers,
                'eol' => isset(SystemType::EOL[$system]) ? new \DateTimeImmutable(SystemType::EOL[$system]) : null,
            ];
        }

        return $rows;
    }

    /**
     * The git repositories that need an upgrade, the most urgent first. The
     * unit of work is the repository: one upgrade of it fixes all its
     * installations.
     *
     * A repository needs an upgrade when one of its installations has an
     * advisory, or runs a framework or a PHP version whose support ends
     * within SOON. Repositories with an ended framework or PHP version come
     * first, then those with the most advisories.
     *
     * @return list<array{repo: GitRepo, installations: int, advisories: int, frameworkEol: ?\DateTimeImmutable, phpEol: ?\DateTimeImmutable}>
     */
    public function repositoriesToUpgrade(): array
    {
        $earliest = static fn (?\DateTimeImmutable $a, ?\DateTimeImmutable $b): ?\DateTimeImmutable => null === $a || (null !== $b && $b < $a) ? $b : $a;

        $advisories = [];
        foreach ($this->gitRepoRepository->findReposWithAdvisoryCount() as $row) {
            $advisories[(string) $row['repo']->getId()] = $row['advisoryCount'];
        }

        $phpEol = [];
        foreach ($this->siteRepository->findPhpVersionsPerInstallation() as $installation => $versions) {
            foreach ($versions as $version) {
                $phpEol[$installation] = $earliest($phpEol[$installation] ?? null, $this->phpReleaseRepository->findForVersion($version)?->getSecuritySupportEnd());
            }
        }

        $repos = [];
        foreach ($this->installationRepository->findWithGitRepo() as $installation) {
            $repo = $installation->getGitTag()->getRepo();
            $id = (string) $repo->getId();
            $repos[$id] ??= ['repo' => $repo, 'installations' => 0, 'advisories' => $advisories[$id] ?? 0, 'frameworkEol' => null, 'phpEol' => null];
            ++$repos[$id]['installations'];
            $repos[$id]['frameworkEol'] = $earliest($repos[$id]['frameworkEol'], self::parseEol($installation->getEol()));
            $repos[$id]['phpEol'] = $earliest($repos[$id]['phpEol'], $phpEol[(string) $installation->getId()] ?? null);
        }

        // True when the framework or the PHP support of the repository ends before $date.
        $before = static function (array $row, \DateTimeImmutable $date) use ($earliest): bool {
            $eol = $earliest($row['frameworkEol'], $row['phpEol']);

            return null !== $eol && $eol < $date;
        };
        $soon = new \DateTimeImmutable(self::SOON);
        $now = new \DateTimeImmutable();

        $rows = array_values(array_filter($repos, static fn (array $row): bool => $row['advisories'] > 0 || $before($row, $soon)));
        usort($rows, static fn (array $a, array $b): int => [$before($b, $now), $b['advisories']] <=> [$before($a, $now), $a['advisories']]);

        return $rows;
    }

    /**
     * The last day of the month in an end of life text such as
     * "01/2027 (in +47 days)", or null when the text has no month.
     */
    public static function parseEol(string $eol): ?\DateTimeImmutable
    {
        if (1 !== preg_match('#^(\d{2})/(\d{4})#', $eol, $matches)) {
            return null;
        }

        return new \DateTimeImmutable(sprintf('%s-%s-01', $matches[2], $matches[1]))->modify('last day of this month');
    }

    /**
     * The servers without harvester contact within STALE.
     *
     * @return list<Server>
     */
    public function staleServers(): array
    {
        return $this->serverRepository->findNotContactedSince(new \DateTimeImmutable(self::STALE));
    }

    public function unprocessedDetectionResults(): int
    {
        return $this->detectionResultRepository->count(['processedAt' => null]);
    }

    public function detectionResultsWithProcessingErrors(): int
    {
        return $this->detectionResultRepository->countWithProcessingErrors();
    }

    public function installationsWithGitChanges(): int
    {
        return $this->installationRepository->countWithGitChanges();
    }

    public function containersWithFindings(): int
    {
        return $this->hostContainerRepository->countWithFindings();
    }

    public function expiredServiceAgreements(): int
    {
        return (int) $this->securityContractRepository->countExpiredContracts();
    }

    /**
     * The Docker images by the number of installations that use them.
     *
     * @return list<array{id: Ulid, organization: string, repository: string, tags: int, installations: int}>
     */
    public function dockerImages(int $limit = 10): array
    {
        return $this->dockerImageRepository->findMostUsed($limit);
    }
}
