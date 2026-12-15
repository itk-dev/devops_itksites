<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Entity\DeployResult;
use App\MessageHandler\DeployResultHandler;
use App\Repository\DeployResultRepository;
use App\Service\DeployResultApplier;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

class DeployResultHandlerTest extends TestCase
{
    private DeployResultRepository&Stub $deployResultRepositoryStub;
    private DeployResultApplier&MockObject $applierMock;
    private EntityManagerInterface&MockObject $entityManagerMock;

    private DeployResultHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->deployResultRepositoryStub = $this->createStub(DeployResultRepository::class);
        $this->applierMock = $this->createMock(DeployResultApplier::class);
        $this->entityManagerMock = $this->createMock(EntityManagerInterface::class);

        $this->handler = new DeployResultHandler(
            $this->deployResultRepositoryStub,
            $this->applierMock,
            $this->entityManagerMock,
        );
    }

    /**
     * A new result is always kept, also when it cannot be applied, e.g. for a
     * server that is not registered yet.
     */
    public function testItPersistsAndAppliesANewDeployResult(): void
    {
        $this->deployResultRepositoryStub->method('findOneBy')->willReturn(null);

        $deployResult = $this->deployResult();

        $this->entityManagerMock->expects($this->once())->method('persist')->with($deployResult);
        $this->entityManagerMock->expects($this->once())->method('flush');
        $this->applierMock->expects($this->once())->method('apply')->with($deployResult);

        $this->handler->__invoke($deployResult);

        $this->assertSame(sha1('srvitkphp84.itkdev.dk/data/www/example/htdocshttps://github.com/itk-dev/example.git1.4.2'), $deployResult->getHash());
        $this->assertNotNull($deployResult->getLastContact());
    }

    /**
     * Redeploying the same tag to the same place changes nothing, so only the
     * timestamp moves.
     */
    public function testItOnlyTouchesTheTimestampForAProcessedDeployResult(): void
    {
        $existingResult = $this->existingResult()->setProcessedAt(new \DateTimeImmutable());

        $this->deployResultRepositoryStub->method('findOneBy')->willReturn($existingResult);

        $this->entityManagerMock->expects($this->never())->method('persist');
        $this->applierMock->expects($this->never())->method('apply');

        $this->handler->__invoke($this->deployResult());

        $this->assertGreaterThan(new \DateTimeImmutable('2020-01-01'), $existingResult->getLastContact());
    }

    /**
     * The first report could not be applied, e.g. because the harvester had not
     * scanned the site yet. The same report applies it now.
     */
    public function testItAppliesAnUnprocessedDeployResultAgain(): void
    {
        $existingResult = $this->existingResult();

        $this->deployResultRepositoryStub->method('findOneBy')->willReturn($existingResult);

        $this->entityManagerMock->expects($this->never())->method('persist');
        $this->applierMock->expects($this->once())->method('apply')->with($existingResult);

        $this->handler->__invoke($this->deployResult());
    }

    private function existingResult(): DeployResult
    {
        return $this->deployResult()->setLastContact(new \DateTimeImmutable('2020-01-01'));
    }

    private function deployResult(): DeployResult
    {
        $deployResult = new DeployResult();
        $deployResult->setServerName('srvitkphp84.itkdev.dk');
        $deployResult->setRootDir('/data/www/example/htdocs');
        $deployResult->setRepoUrl('https://github.com/itk-dev/example.git');
        $deployResult->setTag('1.4.2');

        return $deployResult;
    }
}
