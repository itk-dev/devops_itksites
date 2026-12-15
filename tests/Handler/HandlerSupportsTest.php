<?php

declare(strict_types=1);

namespace App\Tests\Handler;

use App\Entity\DetectionResult;
use App\Handler\DetectionResultHandlerInterface;
use App\Handler\DirectoryHandler;
use App\Handler\DockerImageHandler;
use App\Handler\DrupalHandler;
use App\Handler\GitHandler;
use App\Handler\SymfonyHandler;
use App\Types\DetectionType;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A handler processes only the formats that it knows. Harvester 2.x changed the
 * docker, drupal and symfony formats, but not the dir and git formats.
 */
class HandlerSupportsTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{class-string<DetectionResultHandlerInterface>, string, ?string, bool}>
     */
    public static function provideResults(): iterable
    {
        foreach ([DockerImageHandler::class => DetectionType::DOCKER, DrupalHandler::class => DetectionType::DRUPAL, SymfonyHandler::class => DetectionType::SYMFONY] as $handler => $type) {
            yield $type.' from the TypeScript harvester' => [$handler, $type, null, true];
            yield $type.' from harvester 1.x' => [$handler, $type, '1.4.2', true];
            yield $type.' from harvester 2.x' => [$handler, $type, '2.0.0', false];
        }
        yield 'dir from harvester 2.x' => [DirectoryHandler::class, DetectionType::DIRECTORY, '2.0.0', true];
        yield 'git from harvester 2.x' => [GitHandler::class, DetectionType::GIT, '2.0.0', true];
        yield 'other type' => [DockerImageHandler::class, DetectionType::PHP, '1.4.2', false];
    }

    /**
     * @param class-string<DetectionResultHandlerInterface> $handler
     */
    #[DataProvider('provideResults')]
    public function testSupports(string $handler, string $type, ?string $harvesterVersion, bool $expected): void
    {
        $detectionResult = new DetectionResult()->setType($type)->setHarvesterVersion($harvesterVersion);

        $this->assertSame($expected, self::getContainer()->get($handler)->supports($detectionResult));
    }
}
