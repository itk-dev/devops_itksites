<?php

declare(strict_types=1);

namespace App\Scheduler;

use App\Message\CheckDrupalReleases;
use App\Message\TakeStatsSnapshot;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * The app's one schedule. Tasks declared with #[AsPeriodicTask] or
 * #[AsCronTask] join it, e.g. app:data:purge.
 *
 * Stateful because the worker restarts every 15 minutes (--time-limit=900),
 * which would otherwise reset the clock on each boot and skip runs.
 */
#[AsSchedule]
final readonly class DefaultSchedule implements ScheduleProviderInterface
{
    public function __construct(
        private CacheInterface $cache,
    ) {
    }

    public function getSchedule(): Schedule
    {
        return new Schedule()
            // Check drupal.org releases every 12 hours.
            ->add(RecurringMessage::every('12 hours', new CheckDrupalReleases(), from: '06:00'))
            // Store the dashboard numbers for the trends once a day, before
            // app:data:purge (03:00 with up to 30 minutes jitter) removes
            // old detection results.
            ->add(RecurringMessage::every('1 day', new TakeStatsSnapshot(), from: '02:00'))
            ->stateful($this->cache);
    }
}
