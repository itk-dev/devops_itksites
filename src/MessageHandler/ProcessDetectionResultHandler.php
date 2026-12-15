<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Handler\DetectionResultHandlerInterface;
use App\Message\ProcessDetectionResult;
use App\Repository\DetectionResultRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class ProcessDetectionResultHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DetectionResultRepository $detectionResultRepository,
        private iterable $resultHandlers,
        private int $keepResults,
    ) {
    }

    public function __invoke(ProcessDetectionResult $message): void
    {
        $detectionResult = $this->detectionResultRepository->find($message->detectionResultId);

        if (null !== $detectionResult) {
            // Each run records its own problems, so a replay shows the current state.
            $detectionResult->setProcessingErrors([]);

            /** @var DetectionResultHandlerInterface $handler */
            foreach ($this->resultHandlers as $handler) {
                if ($handler->supports($detectionResult)) {
                    $handler->handleResult($detectionResult);
                    $detectionResult->setProcessedAt(new \DateTimeImmutable());
                }
            }

            $this->entityManager->flush();

            $this->detectionResultRepository->cleanup($detectionResult, $this->keepResults, true);

            $this->entityManager->clear();
            gc_collect_cycles();
        }
    }
}
