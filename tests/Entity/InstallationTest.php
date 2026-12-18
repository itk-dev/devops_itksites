<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Installation;
use App\Entity\Site;
use App\Types\SiteType;
use Doctrine\ORM\EntityManagerInterface;
use Hautelook\AliceBundle\PhpUnit\RefreshDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class InstallationTest extends KernelTestCase
{
    use RefreshDatabaseTrait;

    /**
     * A git checkout reports its version with the commit, e.g. Drupal core on
     * deltag.aarhus.dk, which failed every detection result from 2026-10-14.
     */
    public function testStoresGitCheckoutVersions(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $installation = $entityManager->getRepository(Installation::class)->findOneBy([]);

        $installation
            ->setFrameworkVersion('11.3.x-dev f509c89')
            ->setComposerVersion('2.9.999-dev+3f1a2b4c')
            ->setPhpVersion('8.5.0-dev');
        $entityManager->flush();
        $entityManager->clear();

        $installation = $entityManager->getRepository(Installation::class)->find($installation->getId());
        $this->assertSame('11.3.x-dev f509c89', $installation->getFrameworkVersion());
        $this->assertSame('2.9.999-dev+3f1a2b4c', $installation->getComposerVersion());
    }

    /**
     * The containers of the installation serve its docker sites. The version
     * of a nginx site comes from its own vhost.
     */
    public function testAKnownPhpVersionReplacesTheVersionOfTheDockerSites(): void
    {
        $docker = new Site()->setType(SiteType::DOCKER)->setPhpVersion('8.4');
        $nginx = new Site()->setType(SiteType::NGINX)->setPhpVersion('8.3');
        $installation = new Installation()->addSite($docker)->addSite($nginx);

        $installation->setPhpVersion('unknown');
        $this->assertSame('8.4', $docker->getPhpVersion());

        $installation->setPhpVersion('8.4.29');
        $this->assertSame('8.4.29', $docker->getPhpVersion());
        $this->assertSame('8.3', $nginx->getPhpVersion());
    }
}
