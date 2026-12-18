<?php

declare(strict_types=1);

namespace App\Tests\Handler;

use App\Entity\DetectionResult;
use App\Handler\ComposerHandler;
use App\Handler\DetectionResultHandlerInterface;
use App\Handler\DirectoryHandler;
use App\Handler\DockerImageHandler;
use App\Handler\DrupalHandler;
use App\Handler\GitHandler;
use App\Handler\HostContainersHandler;
use App\Handler\PhpHandler;
use App\Handler\SymfonyHandler;
use App\Types\DetectionType;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A handler processes only the formats that it knows. Servers move from
 * harvester 1.x to 2.x over time, so the handlers support both. The composer,
 * containers and php types exist only in 2.x. A later major version stays
 * unprocessed until a handler supports it.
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
            yield $type.' from harvester 2.x' => [$handler, $type, '2.0.0', true];
            yield $type.' from harvester 3.x' => [$handler, $type, '3.0.0', false];
        }
        foreach ([ComposerHandler::class => DetectionType::COMPOSER, HostContainersHandler::class => DetectionType::CONTAINERS, PhpHandler::class => DetectionType::PHP] as $handler => $type) {
            yield $type.' from harvester 1.x' => [$handler, $type, '1.4.2', false];
            yield $type.' from harvester 2.x' => [$handler, $type, '2.0.0rc1', true];
            yield $type.' from harvester 3.x' => [$handler, $type, '3.0.0', false];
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
