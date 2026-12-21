<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\PreferredDelivery\Controller;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use Exception;
use Pickware\DalBundle\EntityManager;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\PickwareDhl\Config\DhlConfig;
use Pickware\PickwareDhl\PreferredDelivery\ParcelManagementApiClientFactory;
use Pickware\PickwareDhl\PreferredDelivery\Requests\GetAvailableServicesRequest;
use Pickware\PickwareDhl\Storefront\DhlApiProxyRateLimiter;
use Pickware\ShippingBundle\Config\ConfigService;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigDefinition;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigEntity;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Page\GenericPageLoader;
use Shopware\Storefront\Page\GenericPageLoaderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

#[AsController]
#[Route(defaults: ['_routeScope' => ['storefront']])]
class DhlPreferredDeliveryServicesStorefrontController extends StorefrontController
{
    private const PHP_SUNDAY_IDENTIFIER = '0';
    private const PREFERRED_DELIVERY_SETTINGS = [
        'showPreferredDay',
        'showPreferredLocation',
        'showPreferredNeighbour',
        'showNoNeighbourDelivery',
    ];
    private const CACHE_LIFETIME_IN_SECONDS = 300;
    private const STREET_REASON = 'The street of the customer\'s shipping address, free text like any address line. '
        . 'The action only compares its beginning with the names of DHL\'s special locations; it neither stores nor '
        . 'renders the street nor sends it to DHL. DhlPreferredDeliveryServicesStorefrontController.unit.php proves '
        . 'that markup in the street reaches neither the DHL request nor the rendered page.';

    public function __construct(
        #[Autowire(service: GenericPageLoader::class)]
        private readonly GenericPageLoaderInterface $genericPageLoader,
        private readonly EntityManager $entityManager,
        private readonly ConfigService $configService,
        #[Autowire(service: 'monolog.logger.business_events')]
        private readonly LoggerInterface $logger,
        private readonly ParcelManagementApiClientFactory $parcelManagementApiClient,
        private readonly ClockInterface $clock,
        private readonly CartService $cartService,
        private readonly DhlApiProxyRateLimiter $rateLimiter,
        #[Autowire(service: 'cache.object')]
        private readonly CacheInterface $cache,
    ) {}

    #[Route(
        path: '/pickware-dhl/preferred-delivery',
        name: 'pickware-dhl.frontend.preferred-delivery.page',
        options: ['seo' => false],
        defaults: ['XmlHttpRequest' => true],
        methods: ['POST'],
    )]
    public function editPreferredDelivery(
        #[JsonParameter(validations: [new NotBlank(), new Regex('/^[A-Za-z0-9 -]{1,10}\\z/')])] string $zipCode,
        #[JsonParameter(
            validations: [
                new NotBlank(normalizer: 'trim'),
                new Length(max: 255),
            ],
            unconstrainedBecause: self::STREET_REASON,
        )]
        string $street,
        Request $request,
        SalesChannelContext $context,
    ): Response {
        /** @var ShippingMethodConfigEntity $shippingMethodConfiguration */
        $shippingMethodConfiguration = $this->entityManager->findOneBy(
            ShippingMethodConfigDefinition::class,
            (new Criteria())->addFilter(new EqualsFilter('shippingMethodId', $context->getShippingMethod()->getId())),
            $context->getContext(),
        );
        $shippingMethodConfig = $shippingMethodConfiguration ? $shippingMethodConfiguration->getStorefrontConfig() : [];

        $offersPreferredDelivery = count(array_filter(
            self::PREFERRED_DELIVERY_SETTINGS,
            fn(string $setting) => (bool) ($shippingMethodConfig[$setting] ?? false),
        )) > 0;
        if (
            !$offersPreferredDelivery
            || $this->cartService->getCart($context->getToken(), $context)->getLineItems()->count() === 0
        ) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        try {
            $this->rateLimiter->ensureAccepted(
                DhlApiProxyRateLimiter::PREFERRED_DELIVERY,
                $context->getSalesChannelId(),
            );
        } catch (RateLimitExceededException $exception) {
            return new Response(
                '',
                Response::HTTP_TOO_MANY_REQUESTS,
                ['Retry-After' => (string) max(1, $exception->getWaitTime())],
            );
        }

        $availableServices = $this->getAvailableServices($zipCode, $street, $context->getSalesChannelId(), $shippingMethodConfig);

        $page = $this->genericPageLoader->load($request, $context);

        $response = $this->renderStorefront(
            '@Storefront/storefront/pickware-dhl/preferred-delivery-form/preferred-delivery-form.html.twig',
            array_merge(
                [
                    'page' => $page,
                    'availableServices' => $availableServices,
                ],
                $shippingMethodConfig,
            ),
        );

        // Do not index this site, as it should only be reached when at checkout
        $response->headers->set('x-robots-tag', 'noindex');

        return $response;
    }

    /**
     * @param array<string, mixed> $shippingMethodConfig
     *
     * @return array<string, mixed>
     */
    private function getAvailableServices(string $zipCode, string $street, string $salesChannelId, array $shippingMethodConfig): array
    {
        $dhlConfig = new DhlConfig(
            $this->configService->getConfigForSalesChannel(DhlConfig::CONFIG_DOMAIN, $salesChannelId),
        );

        $now = $this->clock->now();
        $daysToAddToDate = 0;
        // The field 'lastOrderTime' holds a time string, optionally with a timezone, that refers to the current day.
        if (array_key_exists('lastOrderTime', $dhlConfig->getConfig()->getRawConfig())) {
            $lastOrderTimeToday = new DateTimeImmutable(
                $now->format('Y-m-d') . ' ' . $dhlConfig->getConfig()['lastOrderTime'],
                $now->getTimezone(),
            );
            if ($now > $lastOrderTimeToday) {
                $daysToAddToDate = $daysToAddToDate + 1;
            }
        }
        if (array_key_exists('processingTimeInDays', $shippingMethodConfig)) {
            $daysToAddToDate = $daysToAddToDate + $shippingMethodConfig['processingTimeInDays'];
        }
        $startDate = DateTime::createFromImmutable($now->add(new DateInterval(sprintf(
            'P%sD',
            $daysToAddToDate,
        ))));

        try {
            $availableServices = $this->cache->get(
                'pickware-dhl-preferred-delivery-' . hash('xxh128', serialize([
                    $dhlConfig->getCustomerNumber(),
                    $dhlConfig->getDhlApiClientConfig()->shouldUseTestingEndpoint(),
                    $zipCode,
                    $startDate->format('Y-m-d'),
                ])),
                /** @return array<string, mixed> */
                function(ItemInterface $item) use ($dhlConfig, $zipCode, $startDate): array {
                    $availableServicesResponse = $this->parcelManagementApiClient
                        ->createDhlParcelManagementApiClient(
                            $dhlConfig->getDhlApiClientConfig(),
                            $dhlConfig->getCustomerNumber(),
                        )
                        ->sendRequest(new GetAvailableServicesRequest($zipCode, $startDate));
                    if ($availableServicesResponse->getStatusCode() !== Response::HTTP_OK) {
                        $item->expiresAfter(0);

                        return [];
                    }
                    $item->expiresAfter(self::CACHE_LIFETIME_IN_SECONDS);

                    return Json::decodeToArray((string) $availableServicesResponse->getBody());
                },
            );
        } catch (Exception $exception) {
            $this->logger->error('Could not retrieve dhl preferred delivery services', [
                'message' => $exception->getMessage(),
                'stackTrace' => $exception->getTraceAsString(),
                'code' => $exception->getCode(),
                'zipCode' => $zipCode,
            ]);
            $availableServices = [];
        }

        $excludedDays = $dhlConfig->getConfig()['excludedDeliveryDays'] ?? [];
        if (array_key_exists('preferredDay', $availableServices) && $availableServices['preferredDay']['available']) {
            $validDays = $availableServices['preferredDay']['validDays'];

            // Filter out all valid days if the weekday they specify is excluded
            $availableDays = array_values(array_filter($validDays, function(array $dayTimeFrame) use ($excludedDays) {
                $currentWeekdayNumber = (new DateTime($dayTimeFrame['start']))->format('w');

                return !in_array($currentWeekdayNumber, $excludedDays) && $currentWeekdayNumber !== self::PHP_SUNDAY_IDENTIFIER;
            }));

            $availableServices['preferredDay']['validDays'] = $availableDays;
        }

        $normalizedStreet = mb_strtolower(trim($street));
        if (
            count(array_filter([
                'Packstation',
                'Paketshop',
                'Postfiliale',
            ], fn(string $specialLocationType) => str_starts_with($normalizedStreet, mb_strtolower($specialLocationType)))) > 0
        ) {
            $availableServices['preferredNeighbour']['available'] = false;
            $availableServices['preferredLocation']['available'] = false;
        }

        return $availableServices;
    }
}
