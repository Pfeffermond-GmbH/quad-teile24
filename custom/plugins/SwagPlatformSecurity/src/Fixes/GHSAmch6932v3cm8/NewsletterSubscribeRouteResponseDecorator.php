<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmch6932v3cm8;

use Shopware\Core\Content\Newsletter\SalesChannel\AbstractNewsletterSubscribeRoute;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Struct\Struct;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\StoreApiResponse;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * @internal
 */
#[Package('after-sales')]
final class NewsletterSubscribeRouteResponseDecorator extends AbstractNewsletterSubscribeRoute
{
    use DeniesDoubleOptInBypass;

    public function __construct(
        private readonly AbstractNewsletterSubscribeRoute $inner,
        private readonly SystemConfigService $systemConfigService,
    ) {
    }

    public function getDecorated(): AbstractNewsletterSubscribeRoute
    {
        return $this->inner;
    }

    /**
     * @deprecated tag:v6.8.0 - Will be removed, use `subscribeWithResponse()` instead.
     *
     * @return StoreApiResponse<covariant Struct>
     */
    public function subscribe(
        RequestDataBag $dataBag,
        SalesChannelContext $context,
        bool $validateStorefrontUrl = true
    ): StoreApiResponse {
        $this->denyDoubleOptInBypass($dataBag, $context);

        return $this->inner->subscribe($dataBag, $context, $validateStorefrontUrl);
    }

    /**
     * @return StoreApiResponse<covariant Struct>
     */
    public function subscribeWithResponse(
        RequestDataBag $dataBag,
        SalesChannelContext $context,
        bool $validateStorefrontUrl = true
    ): StoreApiResponse {
        $this->denyDoubleOptInBypass($dataBag, $context);

        return $this->inner->subscribeWithResponse($dataBag, $context, $validateStorefrontUrl);
    }
}
