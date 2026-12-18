<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\PhpReleaseChecker;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsCommand(
    name: 'app:php:check-releases',
    description: 'Read the PHP branches and their newest releases from php.net',
)]
#[AsPeriodicTask(frequency: '1 day', from: '07:00', jitter: 1800)]
readonly class PhpCheckReleasesCommand
{
    public function __construct(
        private PhpReleaseChecker $phpReleaseChecker,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $rows = [];
        foreach ($this->phpReleaseChecker->check() as $release) {
            $rows[] = [
                $release->getBranch(),
                $release->getLatestVersion() ?? '',
                $release->getLatestSecurityVersion() ?? '',
                $release->getSecuritySupportEnd()->format('Y-m-d'),
            ];
        }
        $io->table(['Branch', 'Latest', 'Latest security', 'Security support until'], $rows);

        return Command::SUCCESS;
    }
}
