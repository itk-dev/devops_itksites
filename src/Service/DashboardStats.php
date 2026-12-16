<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Advisory;
use App\Entity\DetectionResult;
use App\Entity\DockerImageTag;
use App\Entity\Domain;
use App\Entity\GitRepo;
use App\Entity\Installation;
use App\Entity\PackageVersion;
use App\Entity\Server;
use App\Entity\Site;
use App\Repository\GitRepoRepository;
use App\Repository\SecurityContractRepository;
use App\Repository\SiteRepository;
use App\Repository\StatsSnapshotRepository;
use App\Types\SystemType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The numbers on the admin dashboard.
 *
 * Each method is one query, so the dashboard costs a fixed number of queries
 * however many sites we have.
 */
final readonly class DashboardStats
{
    /**
     * The end of security support for each PHP version.
     *
     * @see https://www.php.net/supported-versions.php
     */
    public const array PHP_EOL = [
        '7.4' => '2022-11-28',
        '8.0' => '2023-11-26',
        '8.1' => '2025-12-31',
        '8.2' => '2026-12-31',
        '8.3' => '2027-12-31',
        '8.4' => '2028-12-31',
        '8.5' => '2029-12-31',
    ];

    /**
     * An end of life closer than this is a warning.
     */
    public const string SOON = '+6 months';

    /**
     * A server without harvester contact for longer than this is stale.
     */
    public const string STALE = '-48 hours';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private SiteRepository $siteRepository,
        private SecurityContractRepository $securityContractRepository,
        private GitRepoRepository $gitRepoRepository,
        private StatsSnapshotRepository $statsSnapshotRepository,
    ) {
    }

    /**
     * @return array<string, int>
     */
    public function counts(): array
    {
        $counts = [];
        foreach (['servers' => Server::class, 'installations' => Installation::class, 'sites' => Site::class, 'domains' => Domain::class, 'advisories' => Advisory::class] as $key => $class) {
            $counts[$key] = $this->entityManager->getRepository($class)->count();
        }

        return $counts;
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
            'sitesOnEndedPhp' => $ended($this->phpVersions(), 'sites'),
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

    /**
     * The number of installations with a Drupal project version that
     * drupal.org marks as insecure.
     */
    public function drupalInsecureInstallations(): int
    {
        return $this->countInstallationsWithPackageVersion('pv.drupalInsecure = true');
    }

    public function abandonedPackageInstallations(): int
    {
        return $this->countInstallationsWithPackageVersion('p.abandoned = true');
    }

    public function advisoriesReportedSince(string $since): int
    {
        return (int) $this->entityManager->createQuery(sprintf('SELECT COUNT(a.id) FROM %s a WHERE a.reportedAt >= :since', Advisory::class))
            ->setParameter('since', new \DateTimeImmutable($since))
            ->getSingleScalarResult();
    }

    /**
     * The advisories reported in each of the last $months months, oldest
     * first. DQL has no date functions, so the month is the first seven
     * characters of the "YYYY-MM-DD HH:MM:SS" value.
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

        $rows = $this->entityManager->createQuery(sprintf('SELECT SUBSTRING(a.reportedAt, 1, 7) AS month, COUNT(a.id) AS advisories FROM %s a WHERE a.reportedAt >= :first GROUP BY month', Advisory::class))
            ->setParameter('first', $first)
            ->getArrayResult();
        foreach ($rows as $row) {
            $perMonth[$row['month']] = (int) $row['advisories'];
        }

        return $perMonth;
    }

    /**
     * The number of sites on each PHP version, newest first, with the end of
     * security support of the version.
     *
     * @return list<array{version: string, sites: int, eol: ?\DateTimeImmutable}>
     */
    public function phpVersions(): array
    {
        $rows = $this->entityManager->createQuery(sprintf('SELECT s.phpVersion AS version, COUNT(s.id) AS sites FROM %s s GROUP BY s.phpVersion', Site::class))
            ->getArrayResult();

        $rows = array_map(static fn (array $row): array => [
            'version' => (string) $row['version'],
            'sites' => (int) $row['sites'],
            'eol' => isset(self::PHP_EOL[$row['version']]) ? new \DateTimeImmutable(self::PHP_EOL[$row['version']]) : null,
        ], $rows);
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
        $rows = $this->entityManager->createQuery(sprintf('SELECT s.system, COUNT(s.id) AS servers FROM %s s GROUP BY s.system ORDER BY s.system DESC', Server::class))
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'system' => $row['system'],
            'label' => array_flip(SystemType::CHOICES)[$row['system']] ?? $row['system'],
            'servers' => (int) $row['servers'],
            'eol' => isset(SystemType::EOL[$row['system']]) ? new \DateTimeImmutable(SystemType::EOL[$row['system']]) : null,
        ], $rows);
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

        // The PHP version is on the site, from the containers of the installation.
        $phpEol = [];
        foreach ($this->entityManager->createQuery(sprintf('SELECT i.id AS installation, s.phpVersion FROM %s s JOIN s.installation i', Site::class))->getArrayResult() as $row) {
            $eol = isset(self::PHP_EOL[$row['phpVersion']]) ? new \DateTimeImmutable(self::PHP_EOL[$row['phpVersion']]) : null;
            $phpEol[(string) $row['installation']] = $earliest($phpEol[(string) $row['installation']] ?? null, $eol);
        }

        $repos = [];
        foreach ($this->entityManager->createQuery(sprintf('SELECT i, t, r FROM %s i JOIN i.gitTag t JOIN t.repo r', Installation::class))->getResult() as $installation) {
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
     * The servers that the harvester has reported from, but not within STALE.
     * Servers that it never reported from (for example database servers) are
     * not included.
     *
     * @return list<Server>
     */
    public function staleServers(): array
    {
        return $this->entityManager->createQuery(sprintf('SELECT s FROM %s s WHERE s.lastContactAt < :stale ORDER BY s.lastContactAt ASC', Server::class))
            ->setParameter('stale', new \DateTimeImmutable(self::STALE))
            ->getResult();
    }

    public function unprocessedDetectionResults(): int
    {
        return $this->entityManager->getRepository(DetectionResult::class)->count(['processedAt' => null]);
    }

    public function detectionResultsWithProcessingErrors(): int
    {
        return (int) $this->entityManager->createQuery(sprintf('SELECT COUNT(d.id) FROM %s d WHERE d.processingErrors <> :none', DetectionResult::class))
            ->setParameter('none', '[]')
            ->getSingleScalarResult();
    }

    public function installationsWithGitChanges(): int
    {
        return (int) $this->entityManager->createQuery(sprintf('SELECT COUNT(i.id) FROM %s i WHERE i.gitChangesCount > 0', Installation::class))
            ->getSingleScalarResult();
    }

    public function expiredServiceAgreements(): int
    {
        return (int) $this->securityContractRepository->countExpiredContracts();
    }

    /**
     * The Docker images by the number of installations that use them.
     *
     * @return list<array{id: string, organization: string, repository: string, tags: int, installations: int}>
     */
    public function dockerImages(int $limit = 10): array
    {
        return $this->entityManager->createQuery(sprintf(
            'SELECT di.id, di.organization, di.repository, COUNT(DISTINCT t.id) AS tags, COUNT(DISTINCT i.id) AS installations
            FROM %s t JOIN t.dockerImage di JOIN t.installations i
            GROUP BY di.id, di.organization, di.repository
            ORDER BY installations DESC',
            DockerImageTag::class,
        ))->setMaxResults($limit)->getArrayResult();
    }

    private function countInstallationsWithPackageVersion(string $condition): int
    {
        return (int) $this->entityManager->createQuery(sprintf(
            'SELECT COUNT(DISTINCT i.id) FROM %s pv JOIN pv.package p JOIN pv.installations i WHERE %s',
            PackageVersion::class,
            $condition,
        ))->getSingleScalarResult();
    }
}
