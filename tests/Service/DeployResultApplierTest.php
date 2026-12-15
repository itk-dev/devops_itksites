<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\DeployResult;
use App\Entity\GitRepo;
use App\Entity\GitTag;
use App\Entity\Installation;
use App\Entity\Server;
use App\Repository\InstallationRepository;
use App\Repository\ServerRepository;
use App\Service\DeployResultApplier;
use App\Service\GitTagFactory;
use App\Types\CodeSourceType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Ulid;

class DeployResultApplierTest extends TestCase
{
    private ServerRepository $serverRepositoryStub;
    private InstallationRepository $installationRepositoryStub;
    private GitTagFactory $gitTagFactoryStub;

    private DeployResultApplier $applier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->serverRepositoryStub = $this->createStub(ServerRepository::class);
        $this->installationRepositoryStub = $this->createStub(InstallationRepository::class);
        $this->gitTagFactoryStub = $this->createStub(GitTagFactory::class);

        $this->applier = new DeployResultApplier(
            $this->serverRepositoryStub,
            $this->installationRepositoryStub,
            $this->gitTagFactoryStub,
        );
    }

    public function testItLinksTheTagAndMarksTheInstallationAsAnArtifact(): void
    {
        $installation = new Installation();
        $installation->setGitChanges('M  src/Kernel.php');
        $installation->setGitChangesCount(1);

        $this->installationRepositoryStub->method('findOneBy')->willReturn($installation);
        $this->gitTagFactoryStub->method('resolveGitTag')->willReturn($this->gitTag());

        $deployResult = $this->deployResult();
        $this->applier->apply($deployResult);

        $this->assertNotNull($deployResult->getProcessedAt());
        $this->assertSame([], $deployResult->getProcessingErrors());
        $this->assertSame('1.4.2', $installation->getGitTag()?->getTag());
        $this->assertSame(CodeSourceType::ARTIFACT, $installation->getCodeSource());

        // A deployment has no working copy, so it must not make claims about one.
        $this->assertSame('M  src/Kernel.php', $installation->getGitChanges());
        $this->assertSame(1, $installation->getGitChangesCount());
    }

    /**
     * The result is kept for a server that is not registered yet, and it is
     * applied when the server exists.
     */
    public function testItFindsTheServerByName(): void
    {
        $server = new Server();
        $this->serverRepositoryStub->method('findOneBy')->willReturn($server);
        $this->installationRepositoryStub->method('findOneBy')->willReturn(new Installation());
        $this->gitTagFactoryStub->method('resolveGitTag')->willReturn($this->gitTag());

        $deployResult = $this->deployResult()->setServer(null);
        $this->applier->apply($deployResult);

        $this->assertSame($server, $deployResult->getServer());
        $this->assertNotNull($deployResult->getProcessedAt());
    }

    public function testItRecordsAnUnknownServer(): void
    {
        $this->serverRepositoryStub->method('findOneBy')->willReturn(null);

        $deployResult = $this->deployResult()->setServer(null);
        $this->applier->apply($deployResult);

        $this->assertNull($deployResult->getProcessedAt());
        $this->assertSame(['Unknown server "srvitkphp84.itkdev.dk"'], $deployResult->getProcessingErrors());
    }

    /**
     * An installation cannot be created from a deploy result, so a deployment
     * the harvester has not scanned yet stays unprocessed.
     */
    public function testItRecordsAMissingInstallation(): void
    {
        $this->installationRepositoryStub->method('findOneBy')->willReturn(null);

        $deployResult = $this->deployResult();
        $this->applier->apply($deployResult);

        $this->assertNull($deployResult->getProcessedAt());
        $this->assertSame(['No installation at "/data/www/example/htdocs"'], $deployResult->getProcessingErrors());
    }

    public function testItRecordsATagThatCannotBeResolved(): void
    {
        $installation = new Installation();

        $this->installationRepositoryStub->method('findOneBy')->willReturn($installation);
        $this->gitTagFactoryStub->method('resolveGitTag')->willReturn(null);

        $deployResult = $this->deployResult();
        $this->applier->apply($deployResult);

        $this->assertNull($installation->getGitTag());
        $this->assertNull($installation->getCodeSource());
        $this->assertNull($deployResult->getProcessedAt());
        $this->assertSame(['Cannot resolve tag "1.4.2" of "https://github.com/itk-dev/example.git"'], $deployResult->getProcessingErrors());
    }

    /**
     * Each run records its own problems, so a replay shows the current state.
     */
    public function testItClearsTheErrorsOfAnEarlierRun(): void
    {
        $this->installationRepositoryStub->method('findOneBy')->willReturn(new Installation());
        $this->gitTagFactoryStub->method('resolveGitTag')->willReturn($this->gitTag());

        $deployResult = $this->deployResult()->setProcessingErrors(['No installation at "/data/www/example/htdocs"']);
        $this->applier->apply($deployResult);

        $this->assertSame([], $deployResult->getProcessingErrors());
    }

    private function gitTag(): GitTag
    {
        $gitRepo = new GitRepo();
        $gitRepo->setProvider('github.com')->setOrganization('itk-dev')->setRepo('example');

        $gitTag = new GitTag();
        $gitTag->setTag('1.4.2');
        $gitRepo->addGitTag($gitTag);

        return $gitTag;
    }

    private function deployResult(): DeployResult
    {
        $server = new Server();
        $server->setId(new Ulid());

        $deployResult = new DeployResult();
        $deployResult->setServerName('srvitkphp84.itkdev.dk');
        $deployResult->setRootDir('/data/www/example/htdocs');
        $deployResult->setRepoUrl('https://github.com/itk-dev/example.git');
        $deployResult->setTag('1.4.2');
        $deployResult->setServer($server);

        return $deployResult;
    }
}
