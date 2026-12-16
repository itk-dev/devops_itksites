<?php

declare(strict_types=1);

namespace App\Tests\Service\Drupal;

use App\Service\Drupal\ReleaseHistoryClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ReleaseHistoryClientTest extends TestCase
{
    private const string FIXTURES = __DIR__.'/../../fixtures/drupal/';

    private string $lastUrl = '';

    public function testFetchParsesReleases(): void
    {
        $http = $this->http('release-history-key_auth.xml');
        $history = new ReleaseHistoryClient($http, new NullLogger())->fetch('key_auth');

        self::assertSame('https://updates.drupal.org/release-history/key_auth/current', $this->lastUrl);
        self::assertNotNull($history);

        $fixed = $history->get('2.2.4');
        self::assertNotNull($fixed);
        self::assertSame(['Security update'], $fixed->terms);
        self::assertTrue($fixed->security);
        self::assertFalse($fixed->insecure);

        $installed = $history->get('2.2.0');
        self::assertNotNull($installed);
        self::assertTrue($installed->insecure);
        self::assertFalse($installed->security);

        // Legacy versions are normalised; releases without terms have none.
        $legacy = $history->get('1.1.0');
        self::assertNotNull($legacy);
        self::assertSame([], $legacy->terms);
        self::assertNotNull($history->get('1.0.0-beta1'));
        self::assertNull($history->get('8.x-1.1'));
    }

    public function testFetchSkipsReleasesWithoutVersion(): void
    {
        $body = '<project><releases><release><version></version></release><release><version>2.2.4</version></release></releases></project>';
        $history = new ReleaseHistoryClient(new MockHttpClient(new MockResponse($body)), new NullLogger())->fetch('key_auth');

        self::assertNotNull($history);
        self::assertSame(['2.2.4'], array_keys($history->releases));
    }

    public function testFetchReturnsNullForNonProject(): void
    {
        $client = new ReleaseHistoryClient($this->http('release-history-error.xml'), new NullLogger());

        self::assertNull($client->fetch('not_a_real_project_8406'));
    }

    public function testFetchThrowsOnInvalidXml(): void
    {
        $client = new ReleaseHistoryClient(new MockHttpClient(new MockResponse('<html>')), new NullLogger());

        $this->expectException(\UnexpectedValueException::class);
        $client->fetch('key_auth');
    }

    /**
     * Each check must see a new release at once, so nothing is cached.
     */
    public function testFetchIsNotCached(): void
    {
        $http = $this->http('release-history-key_auth.xml');
        $client = new ReleaseHistoryClient($http, new NullLogger());

        $client->fetch('key_auth');
        $client->fetch('key_auth');
        self::assertSame(2, $http->getRequestsCount());
    }

    private function http(string $fixture): MockHttpClient
    {
        $body = (string) file_get_contents(self::FIXTURES.$fixture);

        return new MockHttpClient(function (string $method, string $url) use ($body): MockResponse {
            $this->lastUrl = $url;

            return new MockResponse($body);
        }, 'https://updates.drupal.org/');
    }
}
