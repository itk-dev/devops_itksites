<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\PhpRelease;
use App\Repository\PhpReleaseRepository;
use App\Service\PhpReleaseChecker;
use Doctrine\ORM\EntityManagerInterface;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

class PhpReleaseCheckerTest extends KernelTestCase
{
    use RefreshDatabaseTrait;

    public function testItStoresTheNewestReleaseAndTheNewestSecurityRelease(): void
    {
        $urls = [];
        $http = new MockHttpClient(static function (string $method, string $url) use (&$urls): MockResponse {
            $urls[] = $url;

            return match ($url) {
                'https://www.php.net/releases/states.php?json' => new JsonMockResponse([
                    '8' => [
                        '8.6' => ['state' => 'stable', 'security_support_end' => '2030-12-31T00:00:00+00:00'],
                        '8.4' => ['state' => 'stable', 'security_support_end' => '2028-12-31T00:00:00+00:00'],
                        '8.1' => ['state' => 'eol', 'security_support_end' => '2025-12-31T00:00:00+00:00'],
                    ],
                    // php.net does not mark this old branch as "eol".
                    '3' => ['3.0' => ['state' => 'stable', 'security_support_end' => '2000-10-20T00:00:00+00:00']],
                ]),
                // A bug fix release after a security release, in no order.
                'https://www.php.net/releases/?json&version=8.4&max=20' => new JsonMockResponse([
                    '8.4.28' => ['tags' => ['security']],
                    '8.4.29' => ['tags' => []],
                    '8.4.9' => ['tags' => ['security']],
                ]),
                'https://www.php.net/releases/?json&version=8.6&max=20' => new JsonMockResponse([
                    '8.6.0' => ['tags' => []],
                ]),
                default => throw new \LogicException('Unexpected request: '.$url),
            };
        }, 'https://www.php.net/');

        $repository = self::getContainer()->get(PhpReleaseRepository::class);
        $checker = new PhpReleaseChecker($http, $repository, self::getContainer()->get(EntityManagerInterface::class));
        $releases = $checker->check();

        $this->assertSame(['8.6', '8.4', '8.1', '3.0'], array_map(static fn (PhpRelease $release): string => $release->getBranch(), $releases));
        $this->assertCount(3, $urls, 'Only the branches with support have their releases read');

        $branch84 = $repository->findOneBy(['branch' => '8.4']);
        $this->assertSame('8.4.29', $branch84->getLatestVersion());
        $this->assertSame('8.4.28', $branch84->getLatestSecurityVersion());
        $this->assertSame('2028-12-31', $branch84->getSecuritySupportEnd()->format('Y-m-d'));

        $branch86 = $repository->findOneBy(['branch' => '8.6']);
        $this->assertSame('8.6.0', $branch86->getLatestVersion());
        $this->assertNull($branch86->getLatestSecurityVersion());

        $this->assertNull($repository->findOneBy(['branch' => '8.1'])->getLatestVersion());
        $this->assertNull($repository->findOneBy(['branch' => '3.0'])->getLatestVersion());
    }
}
