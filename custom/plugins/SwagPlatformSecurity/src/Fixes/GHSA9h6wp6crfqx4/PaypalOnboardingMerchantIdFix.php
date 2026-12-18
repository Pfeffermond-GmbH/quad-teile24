<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA9h6wp6crfqx4;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractPayPalSecurityFix;

/**
 * The fix is applied in the Administration, which stops SwagPayPal from taking the merchant ID of the onboarding return URL
 */
#[Package('checkout')]
class PaypalOnboardingMerchantIdFix extends AbstractPayPalSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-9h6w-p6cr-fqx4';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.8.0.0';
    }
}
