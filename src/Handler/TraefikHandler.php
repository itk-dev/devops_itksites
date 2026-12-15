<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DetectionResult;
use App\Entity\Installation;
use App\Entity\Server;
use App\Entity\TraefikRouter;
use App\Repository\DetectionResultRepository;
use App\Repository\TraefikRouterRepository;
use App\Types\DetectionType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Handler for DetectionResult of type "traefik", which harvester 2.x sends for
 * each server. It replaces the routers of the server.
 *
 * A router does not name its site, so it is linked to the installation of a
 * site by these rules, in this order:
 *
 *  1. A container of the site has the labels that define the router.
 *  2. A container of the site has the labels of the service of the router.
 *  3. A host of the router is a domain of the site.
 *
 * A router that matches no rule belongs to the server itself.
 */
readonly class TraefikHandler implements DetectionResultHandlerInterface
{
    private const string ROUTER_LABEL = '/^traefik\.http\.routers\.([^.]+)\.(.+)$/';
    private const string SERVICE_LABEL = '/^traefik\.http\.services\.([^.]+)\./';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private TraefikRouterRepository $traefikRouterRepository,
        private DetectionResultRepository $detectionResultRepository,
    ) {
    }

    public function handleResult(DetectionResult $detectionResult): void
    {
        try {
            $data = \json_decode($detectionResult->getData(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $detectionResult->addProcessingError('The data is not valid JSON');

            return;
        }

        if (!isset($data->routers) || !is_array($data->routers)) {
            $detectionResult->addProcessingError('The data has no routers');

            return;
        }

        $server = $detectionResult->getServer();
        [$routerSites, $serviceSites, $hostSites] = $this->indexSites($server, $detectionResult);

        $this->traefikRouterRepository->deleteByServer($server);

        foreach ($data->routers as $item) {
            [$name, $provider] = array_pad(explode('@', (string) ($item->name ?? ''), 2), 2, '');
            $service = isset($item->service) ? explode('@', (string) $item->service, 2)[0] : null;
            $hosts = array_values(array_map(strval(...), (array) ($item->hosts ?? [])));

            $router = new TraefikRouter()
                ->setServer($server)
                ->setDetectionResult($detectionResult)
                ->setName($name)
                ->setProvider($provider)
                ->setRule((string) ($item->rule ?? ''))
                ->setHosts($hosts)
                ->setEntryPoints(array_values(array_map(strval(...), (array) ($item->entryPoints ?? []))))
                ->setMiddlewares(array_values(array_map(strval(...), (array) ($item->middlewares ?? []))))
                ->setService($service)
                ->setStatus((string) ($item->status ?? ''))
                ->setErrors(array_values(array_map(strval(...), (array) ($item->error ?? []))));

            if (isset($routerSites[$name])) {
                [$installation, $container] = $routerSites[$name];
                $router->setInstallation($installation)->setContainer($container);
            } elseif (null !== $service && isset($serviceSites[$service])) {
                $router->setInstallation($serviceSites[$service]);
            } else {
                foreach ($hosts as $host) {
                    if (isset($hostSites[$host])) {
                        $router->setInstallation($hostSites[$host]);
                        break;
                    }
                }
            }

            $this->entityManager->persist($router);
        }
    }

    public function supports(DetectionResult $detectionResult): bool
    {
        return DetectionType::TRAEFIK === $detectionResult->getType()
            && 2 === $detectionResult->getHarvesterMajorVersion();
    }

    /**
     * Indexes the sites of the server by the routers and services in the labels
     * of their containers, and by their domains. A docker result that cannot be
     * read is recorded on the traefik result, because its routers are not linked.
     *
     * @return array{array<string, array{Installation, string}>, array<string, Installation>, array<string, Installation>}
     */
    private function indexSites(Server $server, DetectionResult $traefikResult): array
    {
        $routerSites = [];
        $serviceSites = [];
        $hostSites = [];

        foreach ($server->getInstallations() as $installation) {
            foreach ($installation->getSites() as $site) {
                foreach ($site->getDomains() as $domain) {
                    $hostSites[(string) $domain->getAddress()] = $installation;
                }

                // The latest docker result of the dir, not the result of the site: a site can come
                // from a harvester 1.x result, which has no labels, until its 2.x result is processed.
                $siteResult = $this->detectionResultRepository->findOneBy(
                    ['server' => $server, 'type' => DetectionType::DOCKER, 'rootDir' => $site->getRootDir()],
                    ['lastContact' => 'DESC'],
                );
                if (null === $siteResult) {
                    continue;
                }

                try {
                    $siteData = \json_decode($siteResult->getData(), false, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    $traefikResult->addProcessingError(sprintf('The docker result of "%s" is not valid JSON, so its labels are not read', $site->getRootDir()));

                    continue;
                }

                foreach ((array) ($siteData->containers ?? []) as $container) {
                    foreach ((array) ($container->labels ?? []) as $label => $value) {
                        if (1 === preg_match(self::ROUTER_LABEL, (string) $label, $matches)) {
                            $routerSites[$matches[1]] = [$installation, (string) ($container->name ?? '')];
                            if ('service' === $matches[2]) {
                                $serviceSites[(string) $value] = $installation;
                            }
                        } elseif (1 === preg_match(self::SERVICE_LABEL, (string) $label, $matches)) {
                            $serviceSites[$matches[1]] = $installation;
                        }
                    }
                }
            }
        }

        return [$routerSites, $serviceSites, $hostSites];
    }
}
