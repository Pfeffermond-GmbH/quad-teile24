<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAg8r6cxw8f75w;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

/**
 * @internal
 */
#[Package('framework')]
class IntegrationUserDelegationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-g8r6-cxw8-f75w';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.2.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.16.1';
    }
}
