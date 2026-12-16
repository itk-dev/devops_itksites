<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Site;
use App\Repository\SiteRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class SiteRepositoryTest extends KernelTestCase
{
    /**
     * The Sites menu pill counts in SQL what Site::getAdvisoryCount() counts in PHP.
     */
    public function testItCountsTheSitesWithAdvisories(): void
    {
        $repository = self::getContainer()->get(SiteRepository::class);
        $expected = count(array_filter($repository->findAll(), static fn (Site $site): bool => $site->getAdvisoryCount() > 0));

        $this->assertGreaterThan(0, $expected, 'The fixtures have sites with advisories.');
        $this->assertSame($expected, $repository->countWithAdvisories());
    }
}
