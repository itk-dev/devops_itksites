<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\DeployResult;
use App\Repository\DeployResultRepository;
use App\Service\DeployResultApplier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DeployResultHandler
{
    public function __construct(
        private DeployResultRepository $deployResultRepository,
        private DeployResultApplier $applier,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(DeployResult $deployResult): void
    {
        $hash = $deployResult->generateHash()->getHash();
        $existingResult = $this->deployResultRepository->findOneBy(['hash' => $hash]);

        if (null === $existingResult) {
            // Every report is kept, also when it cannot be applied yet.
            $deployResult->setLastContact(new \DateTimeImmutable());
            $this->entityManager->persist($deployResult);

            $this->applier->apply($deployResult);
        } else {
            $existingResult->setLastContact(new \DateTimeImmutable());

            // Redeploying the same tag to the same place changes nothing, except
            // when the first report could not be applied, e.g. because the
            // harvester had not scanned the site yet.
            if (null === $existingResult->getProcessedAt()) {
                $this->applier->apply($existingResult);
            }
        }

        $this->entityManager->flush();
        $this->entityManager->clear();
    }
}
