<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA297q7w28fxwf;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractPayPalSecurityFix;

/**
 * The fix is applied in the Administration, which validates the PayPal resource ID before SwagPayPal renders it into the order detail
 */
#[Package('checkout')]
class PaypalResourceIdXssFix extends AbstractPayPalSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-297q-7w28-fxwf';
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
