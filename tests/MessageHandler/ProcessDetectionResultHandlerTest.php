<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Entity\DetectionResult;
use App\Handler\DetectionResultHandlerInterface;
use App\Message\ProcessDetectionResult;
use App\MessageHandler\ProcessDetectionResultHandler;
use App\Repository\DetectionResultRepository;
use App\Types\DetectionType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Ulid;

class ProcessDetectionResultHandlerTest extends TestCase
{
    private DetectionResultRepository $detectionResultRepositoryMock;
    private EntityManagerInterface $entityManagerMock;
    private DetectionResultHandlerInterface $dirResultHandler;
    private DetectionResultHandlerInterface $nginxResultHandler;
    private ProcessDetectionResultHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->detectionResultRepositoryMock = $this->createMock(DetectionResultRepository::class);
        $this->entityManagerMock = $this->createStub(EntityManagerInterface::class);
        $connectionMock = $this->createStub(Connection::class);
        $this->entityManagerMock->method('getConnection')->willReturn($connectionMock);

        $this->dirResultHandler = $this->createMock(DetectionResultHandlerInterface::class);
        $this->nginxResultHandler = $this->createMock(DetectionResultHandlerInterface::class);

        $this->dirResultHandler->method('supports')
            ->willReturnCallback(static fn (DetectionResult $result): bool => DetectionType::DIRECTORY === $result->getType());
        $this->nginxResultHandler->method('supports')
            ->willReturnCallback(static fn (DetectionResult $result): bool => DetectionType::NGINX === $result->getType());

        $this->handler = new ProcessDetectionResultHandler(
            $this->entityManagerMock,
            $this->detectionResultRepositoryMock,
            [$this->dirResultHandler, $this->nginxResultHandler],
            5
        );
    }

    public function testInvoke(): void
    {
        $message = new ProcessDetectionResult(new Ulid());

        $dirDetectionResult = new DetectionResult();
        $dirDetectionResult->setType(DetectionType::DIRECTORY);

        $this->detectionResultRepositoryMock->expects($this->once())->method('find')->willReturn($dirDetectionResult);

        $this->dirResultHandler->expects($this->once())->method('handleResult');
        $this->nginxResultHandler->expects($this->never())->method('handleResult');

        $this->handler->__invoke($message);

        $this->assertNotNull($dirDetectionResult->getProcessedAt());
    }

    public function testResultThatNoHandlerSupportsIsNotMarkedProcessed(): void
    {
        $phpDetectionResult = new DetectionResult();
        $phpDetectionResult->setType(DetectionType::PHP);

        $this->detectionResultRepositoryMock->expects($this->once())->method('find')->willReturn($phpDetectionResult);
        $this->detectionResultRepositoryMock->expects($this->once())->method('cleanup');

        $this->dirResultHandler->expects($this->never())->method('handleResult');
        $this->nginxResultHandler->expects($this->never())->method('handleResult');

        $this->handler->__invoke(new ProcessDetectionResult(new Ulid()));

        $this->assertNull($phpDetectionResult->getProcessedAt());
    }
}
