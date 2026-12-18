<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmch6932v3cm8;

use Shopware\Core\Content\Newsletter\SalesChannel\NewsletterSubscribeRoute;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/**
 * @internal
 */
#[Package('after-sales')]
trait DeniesDoubleOptInBypass
{
    /**
     * `option=confirmSubscribe` maps straight to the active `optIn` state. Downgrade it to the
     * regular subscribe flow whenever double opt-in applies, so activating a subscription still
     * requires the dedicated confirmation route with a valid hash and `em` proof.
     */
    private function denyDoubleOptInBypass(RequestDataBag $dataBag, SalesChannelContext $context): void
    {
        if ($dataBag->get('option') !== NewsletterSubscribeRoute::OPTION_CONFIRM_SUBSCRIBE) {
            return;
        }

        if (!$this->doiApplies($context)) {
            return;
        }

        $dataBag->set('option', NewsletterSubscribeRoute::OPTION_SUBSCRIBE);
    }

    private function doiApplies(SalesChannelContext $context): bool
    {
        $salesChannelId = $context->getSalesChannelId();

        return $this->systemConfigService->getBool('core.newsletter.doubleOptIn', $salesChannelId)
            || $this->systemConfigService->getBool('core.newsletter.doubleOptInRegistered', $salesChannelId);
    }
}
