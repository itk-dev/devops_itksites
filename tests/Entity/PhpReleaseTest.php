<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\PhpRelease;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhpReleaseTest extends TestCase
{
    #[DataProvider('statusProvider')]
    public function testStatus(string $version, ?string $expected): void
    {
        // 8.4.29 is a bug fix release after the security release 8.4.28.
        $release = new PhpRelease('8.4')
            ->setSecuritySupportEnd(new \DateTimeImmutable('2028-12-31'))
            ->setReleases('8.4.29', '8.4.28');

        $this->assertSame($expected, $release->status($version, new \DateTimeImmutable('2026-12-18')));
    }

    public static function statusProvider(): iterable
    {
        yield 'newest' => ['8.4.29', null];
        yield 'after a bug fix release' => ['8.4.28', PhpRelease::OUTDATED];
        yield 'before a security release' => ['8.4.27', PhpRelease::INSECURE];
        yield 'two digit patch' => ['8.4.5', PhpRelease::INSECURE];
        yield 'no patch level' => ['8.4', null];
    }

    public function testAVersionWithoutSupportIsUnsupported(): void
    {
        $release = new PhpRelease('8.1')->setSecuritySupportEnd(new \DateTimeImmutable('2025-12-31'));

        $this->assertSame(PhpRelease::UNSUPPORTED, $release->status('8.1.31', new \DateTimeImmutable('2026-12-18')));
        $this->assertSame(PhpRelease::UNSUPPORTED, $release->status('8.1', new \DateTimeImmutable('2026-12-18')));
    }

    public function testBranchOf(): void
    {
        $this->assertSame('8.4', PhpRelease::branchOf('8.4.29'));
        $this->assertSame('8.4', PhpRelease::branchOf('8.4'));
    }
}
