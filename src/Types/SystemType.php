<?php

declare(strict_types=1);

namespace App\Types;

/**
 * Class SystemType.
 *
 * The different OS's support in our server setup.
 *
 * Ubuntu LTS is even-numbered releases only, so only those are offered.
 */
class SystemType
{
    public const CHOICES = [
        'Ubuntu 16.04' => 'ubuntu1604',
        'Ubuntu 18.04' => 'ubuntu1804',
        'Ubuntu 20.04' => 'ubuntu2004',
        'Ubuntu 22.04' => 'ubuntu2204',
        'Ubuntu 24.04' => 'ubuntu2404',
        'Ubuntu 26.04' => 'ubuntu2604',
        'Debian 9' => 'deb9',
        'Debian 10' => 'deb10',
        'Debian 11' => 'deb11',
        'Debian 12' => 'deb12',
    ];

    /**
     * The end of standard support for each system. For Debian, this is the
     * end of LTS.
     *
     * @see https://ubuntu.com/about/release-cycle
     * @see https://wiki.debian.org/LTS
     */
    public const array EOL = [
        'ubuntu1604' => '2021-04-30',
        'ubuntu1804' => '2023-05-31',
        'ubuntu2004' => '2025-05-31',
        'ubuntu2204' => '2027-04-30',
        'ubuntu2404' => '2029-04-30',
        'ubuntu2604' => '2031-04-30',
        'deb9' => '2022-06-30',
        'deb10' => '2024-06-30',
        'deb11' => '2026-08-31',
        'deb12' => '2028-06-30',
    ];
}
