<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Domain;
use App\Entity\Server;
use App\Entity\TraefikRouter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DomainTest extends TestCase
{
    /**
     * @param list<array{list<string>, list<string>}> $routers hosts and entry points of each router
     */
    #[DataProvider('exposureProvider')]
    public function testIsPublicFromTheTraefikRoutesOfTheHost(array $routers, ?bool $public, int $count): void
    {
        $server = new Server();
        foreach ($routers as [$hosts, $entryPoints]) {
            $server->getTraefikRouters()->add(new TraefikRouter()->setHosts($hosts)->setEntryPoints($entryPoints));
        }
        $domain = new Domain()->setAddress('probe.example.com')->setServer($server);

        $this->assertSame($public, $domain->isPublic());
        $this->assertCount($count, $domain->getTraefikRouters());
    }

    /**
     * @return iterable<string, array{list<array{list<string>, list<string>}>, ?bool, int}>
     */
    public static function exposureProvider(): iterable
    {
        yield 'no traefik data' => [[], null, 0];
        yield 'routes of other hosts only' => [[[['other.example.com'], ['websecure']]], null, 0];
        yield 'internal route' => [[[['probe.example.com'], ['internal']], [['other.example.com'], ['websecure']]], false, 1];
        yield 'public route' => [[[['probe.example.com'], ['internal']], [['probe.example.com'], ['web']]], true, 2];
    }
}
