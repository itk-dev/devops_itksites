<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\PhpRelease;
use App\Repository\PhpReleaseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads the PHP branches and their releases from php.net.
 */
class PhpReleaseChecker
{
    private const string STATES_PATH = 'releases/states.php?json';
    private const string RELEASES_PATH_PATTERN = 'releases/?json&version=%s&max=%d';
    private const string TAG_SECURITY = 'security';

    /**
     * The releases to read for each branch. A branch gets a release about each
     * month, and most of them are security releases.
     */
    private const int MAX_RELEASES = 20;

    public function __construct(
        #[Target('php_net.client')]
        private readonly HttpClientInterface $phpNetClient,
        private readonly PhpReleaseRepository $phpReleaseRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<PhpRelease> the branches, newest first
     */
    public function check(): array
    {
        $now = new \DateTimeImmutable();
        $releases = [];
        foreach ($this->phpNetClient->request('GET', self::STATES_PATH)->toArray() as $branches) {
            foreach ($branches as $branch => $state) {
                $release = $this->phpReleaseRepository->findOneBy(['branch' => (string) $branch]);
                if (null === $release) {
                    $release = new PhpRelease((string) $branch);
                    $this->entityManager->persist($release);
                }
                $release->setSecuritySupportEnd(new \DateTimeImmutable($state['security_support_end']));

                // The versions of a branch without support are unsupported, so
                // their releases are not needed. php.net does not mark all old
                // branches as "eol", e.g. 3.0.
                $release->setReleases(...($release->getSecuritySupportEnd() < $now ? [null, null] : $this->latest((string) $branch)));
                $releases[] = $release;
            }
        }

        $this->entityManager->flush();
        usort($releases, static fn (PhpRelease $a, PhpRelease $b): int => version_compare($b->getBranch(), $a->getBranch()));

        return $releases;
    }

    /**
     * @return array{?string, ?string} the newest release and the newest security release
     */
    private function latest(string $branch): array
    {
        $versions = $this->phpNetClient->request('GET', sprintf(self::RELEASES_PATH_PATTERN, $branch, self::MAX_RELEASES))->toArray();
        $newest = static fn (array $versions): ?string => array_reduce(
            array_map(strval(...), array_keys($versions)),
            static fn (?string $carry, string $version): string => null === $carry || version_compare($version, $carry, '>') ? $version : $carry,
        );

        return [
            $newest($versions),
            $newest(array_filter($versions, static fn (array $release): bool => in_array(self::TAG_SECURITY, $release['tags'] ?? [], true))),
        ];
    }
}
