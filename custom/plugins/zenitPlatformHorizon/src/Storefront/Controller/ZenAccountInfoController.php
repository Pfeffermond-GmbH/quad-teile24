<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Storefront\Controller;

use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Delivers the personal data of the logged in customer for the header.
 * The header is cached for all customers alike (ESI), so this data is loaded
 * separately by the ZenAccountInfo storefront plugin - never cached.
 */
#[Route(defaults: ['_routeScope' => ['storefront']])]
class ZenAccountInfoController extends StorefrontController
{
    #[Route(path: '/zenit/platform-horizon/account/info', name: 'widgets.zenit.platform.horizon.account.info', options: ['seo' => false], defaults: ['XmlHttpRequest' => true, '_noStore' => true], methods: ['GET'])]
    public function accountInfo(SalesChannelContext $context): Response
    {
        $customer = $context->getCustomer();

        if ($customer === null || $customer->getGuest()) {
            return new Response(null, Response::HTTP_NO_CONTENT);
        }

        $initials = mb_substr($customer->getFirstName(), 0, 1) . mb_substr($customer->getLastName(), 0, 1);

        return new JsonResponse([
            'initials' => mb_strtoupper($initials),
            'firstName' => $customer->getFirstName(),
            'email' => $customer->getEmail(),
        ]);
    }
}
