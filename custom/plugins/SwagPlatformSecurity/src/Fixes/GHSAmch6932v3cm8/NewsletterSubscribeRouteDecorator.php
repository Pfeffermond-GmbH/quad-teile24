<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmch6932v3cm8;

use Shopware\Core\Content\Newsletter\SalesChannel\AbstractNewsletterSubscribeRoute;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\NoContentResponse;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * @internal
 */
#[Package('after-sales')]
final class NewsletterSubscribeRouteDecorator extends AbstractNewsletterSubscribeRoute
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

    public function subscribe(
        RequestDataBag $dataBag,
        SalesChannelContext $context,
        bool $validateStorefrontUrl = true
    ): NoContentResponse {
        $this->denyDoubleOptInBypass($dataBag, $context);

        return $this->inner->subscribe($dataBag, $context, $validateStorefrontUrl);
    }
}
