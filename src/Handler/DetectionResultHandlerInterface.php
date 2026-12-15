<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;

/**
 * DetectionResultHandlerInterface.
 *
 * All result handlers must implement this interface to enable proper processing
 * of result. This is used by the DI container to determine what services to inject
 */
interface DetectionResultHandlerInterface
{
    /**
     * Handle the detection result.
     */
    public function handleResult(DetectionResult $detectionResult): void;

    /**
     * Does the handler know the type and the format of the detection result.
     *
     * A result that no handler supports is kept, and it is processed when a handler supports it.
     */
    public function supports(DetectionResult $detectionResult): bool;
}
