<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\PersistDetectionResult;
use App\Message\ProcessDetectionResult;
use App\Repository\DetectionResultRepository;
use App\Repository\ServerRepository;
use App\Types\DetectionType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final readonly class PersistDetectionResultHandler
{
    public function __construct(
        private ServerRepository $serverRepository,
        private DetectionResultRepository $detectionResultRepository,
        private EntityManagerInterface $entityManager,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function __invoke(PersistDetectionResult $message): void
    {
        $server = $this->serverRepository->findOneBy(['apiKey' => $message->serverApiKey]);

        if (null === $server) {
            throw new UnrecoverableMessageHandlingException('Server not found.');
        }

        $result = $message->detectionResult;
        $server->updateLastContactAt($message->receivedAt, $result->getHarvesterVersion());
        $result->setServer($server);

        $hash = $result->generateHash()->getHash();
        $existingResult = $this->detectionResultRepository->findOneBy(['server' => $server, 'hash' => $hash]);

        // New results should trigger cleanup and be sent to the queue for further processing.
        if (null === $existingResult) {
            $this->entityManager->persist($result);
            $result->setLastContact($message->receivedAt);

            $this->entityManager->flush();

            $id = $result->getId();
            if (null !== $id) {
                $this->messageBus->dispatch(
                    new ProcessDetectionResult($id)
                );
            }
        // Existing results only take the timestamp and the envelope, which is not part of the hash
        } else {
            $existingResult
                ->setLastContact($message->receivedAt)
                ->setHarvesterVersion($result->getHarvesterVersion())
                ->setErrors($result->getErrors())
                ->setWarnings($result->getWarnings());

            $this->entityManager->flush();

            // Except dir results: they decide which installations exist, so re-apply them to
            // remove anything recreated since they were first processed (e.g. by a replay).
            // And traefik results: the docker results of the sites decide which site a router
            // belongs to, and these can change when the routers do not.
            // And results that no handler supported yet: a handler that was added since then processes them.
            $reprocess = in_array($existingResult->getType(), [DetectionType::DIRECTORY, DetectionType::TRAEFIK], true)
                || null === $existingResult->getProcessedAt();
            if ($reprocess && null !== $id = $existingResult->getId()) {
                $this->messageBus->dispatch(new ProcessDetectionResult($id));
            }
        }

        $this->entityManager->clear();
    }
}
