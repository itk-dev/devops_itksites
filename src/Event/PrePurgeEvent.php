<?php

declare(strict_types=1);

namespace App\Event;

/**
 * Dispatched by app:data:purge before it removes the detection results not
 * seen since $before. The removal cascades to their installations, sites and
 * domains, so a listener sees the data as it was before the purge.
 */
final readonly class PrePurgeEvent
{
    public function __construct(
        public \DateTimeInterface $before,
    ) {
    }
}
