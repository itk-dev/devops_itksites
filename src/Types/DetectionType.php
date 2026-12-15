<?php

declare(strict_types=1);

namespace App\Types;

class DetectionType
{
    public const COMPOSER = 'composer';
    public const DIRECTORY = 'dir';
    public const DOCKER = 'docker';
    public const DRUPAL = 'drupal';
    public const GIT = 'git';
    public const NGINX = 'nginx';
    public const PHP = 'php';
    public const SYMFONY = 'symfony';

    public const CHOICES = [
        'Composer' => self::COMPOSER,
        'Directory' => self::DIRECTORY,
        'Docker' => self::DOCKER,
        'Drupal' => self::DRUPAL,
        'Git' => self::GIT,
        'Nginx' => self::NGINX,
        'PHP' => self::PHP,
        'Symfony' => self::SYMFONY,
    ];
}
