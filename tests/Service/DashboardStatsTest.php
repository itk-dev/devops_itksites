<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\DashboardStats;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class DashboardStatsTest extends KernelTestCase
{
    #[DataProvider('eolProvider')]
    public function testItParsesTheEndOfLifeMonth(string $eol, ?string $expected): void
    {
        $this->assertSame($expected, DashboardStats::parseEol($eol)?->format('Y-m-d'));
    }

    public static function eolProvider(): iterable
    {
        yield 'month with day count' => ['01/2027 (in +47 days)', '2027-01-31'];
        yield 'expired' => ['07/2023 Expired', '2023-07-31'];
        yield 'leap year' => ['02/2028', '2028-02-29'];
        yield 'empty' => ['', null];
        yield 'no month' => ['unknown', null];
    }

    /**
     * Each listed repository has advisories or a support end within SOON, and
     * the repositories with ended support come first.
     */
    public function testItListsTheRepositoriesToUpgrade(): void
    {
        $rows = self::getContainer()->get(DashboardStats::class)->repositoriesToUpgrade();

        $this->assertNotEmpty($rows, 'The fixtures have repositories with advisories.');

        $soon = new \DateTimeImmutable(DashboardStats::SOON);
        $now = new \DateTimeImmutable();
        $ended = [];
        foreach ($rows as $row) {
            $eol = array_filter([$row['frameworkEol'], $row['phpEol']]);
            $this->assertTrue($row['advisories'] > 0 || [] !== array_filter($eol, static fn (\DateTimeImmutable $date): bool => $date < $soon), (string) $row['repo']);
            $this->assertGreaterThan(0, $row['installations']);
            $ended[] = [] !== array_filter($eol, static fn (\DateTimeImmutable $date): bool => $date < $now);
        }

        $sorted = $ended;
        rsort($sorted);
        $this->assertSame($sorted, $ended, 'Repositories with ended support come first.');
    }
}
