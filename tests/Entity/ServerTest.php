<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Server;
use PHPUnit\Framework\TestCase;

class ServerTest extends TestCase
{
    public function testUpdateLastContactAtKeepsTheNewestHarvesterVersion(): void
    {
        $server = new Server();

        $server->updateLastContactAt(new \DateTimeImmutable('2026-12-16 10:00'), '2.0.0');
        $this->assertSame('2.0.0', $server->getHarvesterVersion());

        // An older message that arrives late changes nothing.
        $server->updateLastContactAt(new \DateTimeImmutable('2026-12-16 09:00'), '1.0.0');
        $this->assertSame('2.0.0', $server->getHarvesterVersion());

        // The TypeScript harvester sends no version.
        $server->updateLastContactAt(new \DateTimeImmutable('2026-12-16 11:00'), null);
        $this->assertNull($server->getHarvesterVersion());
    }
}
