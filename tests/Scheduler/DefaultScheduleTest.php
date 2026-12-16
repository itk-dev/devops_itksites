<?php

declare(strict_types=1);

namespace App\Tests\Scheduler;

use App\Message\CheckDrupalReleases;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Messenger\RunCommandMessage;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\Trigger\TriggerInterface;

class DefaultScheduleTest extends KernelTestCase
{
    public function testDefaultIsTheOnlyScheduleTransport(): void
    {
        self::bootKernel();
        $receivers = self::getContainer()->get('messenger.receiver_locator');

        $this->assertTrue($receivers->has('scheduler_default'));
        $this->assertFalse($receivers->has('scheduler_drupal_releases'));
    }

    public function testIsStatefulAndHoldsTheDrupalCheckAndThePurge(): void
    {
        self::bootKernel();
        /** @var Schedule $schedule */
        $schedule = self::getContainer()->get('scheduler.provider.default');

        // Stateful, so the worker's 15 minute restarts do not skip runs.
        $this->assertNotNull($schedule->getState());

        $triggers = [];
        foreach ($schedule->getRecurringMessages() as $message) {
            $triggers[$this->messageOf($message)::class][] = $message->getTrigger();
        }
        $this->assertEqualsCanonicalizing([CheckDrupalReleases::class, RunCommandMessage::class], array_keys($triggers));

        // Every 12 hours from 06:00, and every 15 minutes on Wednesdays. The
        // periodic trigger starts today, so the days are in the next week.
        $tuesday = new \DateTimeImmutable('next tuesday');
        $nextDrupalCheck = static fn (string $after): \DateTimeImmutable => min(array_map(
            static fn (TriggerInterface $trigger): \DateTimeImmutable => $trigger->getNextRunDate($tuesday->modify($after)),
            $triggers[CheckDrupalReleases::class],
        ));
        $this->assertEquals($tuesday->modify('18:00'), $nextDrupalCheck('07:00'), 'Tuesday');
        $this->assertEquals($tuesday->modify('+1 day 00:00'), $nextDrupalCheck('19:00'), 'Tuesday evening');
        $this->assertEquals($tuesday->modify('+1 day 10:15'), $nextDrupalCheck('+1 day 10:05'), 'Wednesday');
        $this->assertEquals($tuesday->modify('+2 days 06:00'), $nextDrupalCheck('+1 day 23:50'), 'Wednesday night');
        $this->assertEquals($tuesday->modify('+2 days 18:00'), $nextDrupalCheck('+2 days 07:00'), 'Thursday');
    }

    private function messageOf(RecurringMessage $message): object
    {
        $context = new MessageContext('default', $message->getId(), $message->getTrigger(), new \DateTimeImmutable());

        return iterator_to_array($message->getMessages($context))[0];
    }
}
