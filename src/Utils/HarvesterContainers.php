<?php

declare(strict_types=1);

namespace App\Utils;

use App\Entity\DetectionResult;

/**
 * Harvester 2.x sends the composer, drupal, php and symfony results for each
 * container of a site. The containers run the same code, so the handlers read
 * one of them: phpfpm, or the first container when there is no phpfpm.
 */
final class HarvesterContainers
{
    private const string PHP_CONTAINER = 'phpfpm';

    /**
     * Returns null, and records why on the result, when the data has no container.
     */
    public static function main(DetectionResult $detectionResult): ?object
    {
        try {
            $data = \json_decode($detectionResult->getData(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $detectionResult->addProcessingError('The data is not valid JSON');

            return null;
        }

        $containers = $data->containers ?? null;
        if (!is_array($containers) || [] === $containers) {
            $detectionResult->addProcessingError('The data has no containers');

            return null;
        }

        foreach ($containers as $container) {
            if (self::PHP_CONTAINER === ($container->name ?? null)) {
                return $container;
            }
        }

        return is_object($containers[0]) ? $containers[0] : null;
    }
}
