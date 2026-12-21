<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\LocationFinder\Controller;

use Pickware\DalBundle\EntityManager;
use Pickware\HttpUtils\ResponseFactory;
use Pickware\PickwareDhl\LocationFinder\LocationFinderApiClientFactory;
use Pickware\PickwareDhl\LocationFinder\LocationFinderResponseProcessor;
use Pickware\PickwareDhl\LocationFinder\ProviderLocation;
use Pickware\PickwareDhl\LocationFinder\Requests\FindLocationsByAddressRequest;
use Pickware\PickwareDhl\LocationFinder\Requests\FindLocationsByCoordinatesRequest;
use Pickware\PickwareDhl\Storefront\DhlApiProxyRateLimiter;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigDefinition;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigEntity;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

#[AsController]
#[Route(defaults: ['_routeScope' => ['storefront']])]
class LocationFinderStorefrontController extends StorefrontController
{
    private const SPECIAL_ADDRESS_SETTINGS = [
        'showPackstation',
        'showPostOffice',
        'showPaketshop',
    ];
    private const CACHE_LIFETIME_IN_SECONDS = 300;

    public function __construct(
        private readonly LocationFinderApiClientFactory $locationFinderApiClientFactory,
        private readonly LocationFinderResponseProcessor $locationFinderResponseProcessor,
        private readonly EntityManager $entityManager,
        private readonly DhlApiProxyRateLimiter $rateLimiter,
        #[Autowire(service: 'cache.object')]
        private readonly CacheInterface $cache,
    ) {}

    #[Route(
        path: '/pickware-dhl/location-finder/locations',
        name: 'pickware-dhl.frontend.location-finder.locations',
        options: ['seo' => false],
        defaults: ['XmlHttpRequest' => true],
        methods: ['GET'],
    )]
    public function getLocations(
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^[A-Za-z0-9 -]{1,10}\\z/'])]
        ?string $zipcode,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_FLOAT, options: ['min_range' => -90, 'max_range' => 90])]
        ?float $latitude,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_FLOAT, options: ['min_range' => -180, 'max_range' => 180])]
        ?float $longitude,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_FLOAT, options: ['min_range' => 0])]
        ?float $radiusInMeters,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^(packstation|paketshop|post-office)\\z/'])]
        ?string $allowedLocationType,
        SalesChannelContext $context,
    ): Response {
        if (!$this->offersSpecialAddresses($context)) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        if ($latitude !== null && $longitude !== null) {
            $dhlApiRequest = new FindLocationsByCoordinatesRequest(
                $latitude,
                $longitude,
                $radiusInMeters ? (int) $radiusInMeters : null,
            );
        } else {
            if (!$zipcode) {
                return ResponseFactory::createParameterMissingResponse('zipcode');
            }

            $dhlApiRequest = new FindLocationsByAddressRequest($zipcode);
        }

        try {
            $this->rateLimiter->ensureAccepted(DhlApiProxyRateLimiter::LOCATION_FINDER, $context->getSalesChannelId());
        } catch (RateLimitExceededException $exception) {
            return new Response(
                '',
                Response::HTTP_TOO_MANY_REQUESTS,
                ['Retry-After' => (string) max(1, $exception->getWaitTime())],
            );
        }

        $locations = $this->cache->get(
            'pickware-dhl-location-finder-' . hash('xxh128', serialize([
                (string) $dhlApiRequest->getUri(),
                $allowedLocationType,
            ])),
            /** @return list<ProviderLocation> */
            function(ItemInterface $item) use ($dhlApiRequest, $allowedLocationType): array {
                $dhlApiResponse = $this->locationFinderApiClientFactory
                    ->createLocationFinderApiClient()
                    ->sendRequest($dhlApiRequest);
                $item->expiresAfter(
                    $dhlApiResponse->getStatusCode() === Response::HTTP_OK ? self::CACHE_LIFETIME_IN_SECONDS : 0,
                );

                return $this->locationFinderResponseProcessor->processResponse($dhlApiResponse, $allowedLocationType);
            },
        );

        return new JsonResponse($locations);
    }

    private function offersSpecialAddresses(SalesChannelContext $context): bool
    {
        /** @var ?ShippingMethodConfigEntity $shippingMethodConfig */
        $shippingMethodConfig = $this->entityManager->findOneBy(
            ShippingMethodConfigDefinition::class,
            ['shippingMethodId' => $context->getShippingMethod()->getId()],
            $context->getContext(),
        );
        $storefrontConfig = $shippingMethodConfig?->getStorefrontConfig() ?? [];

        return count(array_filter(
            self::SPECIAL_ADDRESS_SETTINGS,
            fn(string $setting) => (bool) ($storefrontConfig[$setting] ?? false),
        )) > 0;
    }
}
