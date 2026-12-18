<?php

declare(strict_types=1);

namespace App\Types;

class DetectionType
{
    public const COMPOSER = 'composer';
    public const CONTAINERS = 'containers';
    public const DIRECTORY = 'dir';
    public const DOCKER = 'docker';
    public const DRUPAL = 'drupal';
    public const GIT = 'git';
    public const NGINX = 'nginx';
    public const PHP = 'php';
    public const SYMFONY = 'symfony';
    public const TRAEFIK = 'traefik';

    /**
     * The types of results that describe the server, not a dir on the server.
     */
    public const array SERVER_TYPES = [self::CONTAINERS, self::DIRECTORY, self::TRAEFIK];

    public const CHOICES = [
        'Composer' => self::COMPOSER,
        'Containers' => self::CONTAINERS,
        'Directory' => self::DIRECTORY,
        'Docker' => self::DOCKER,
        'Drupal' => self::DRUPAL,
        'Git' => self::GIT,
        'Nginx' => self::NGINX,
        'PHP' => self::PHP,
        'Symfony' => self::SYMFONY,
        'Traefik' => self::TRAEFIK,
    ];
}
