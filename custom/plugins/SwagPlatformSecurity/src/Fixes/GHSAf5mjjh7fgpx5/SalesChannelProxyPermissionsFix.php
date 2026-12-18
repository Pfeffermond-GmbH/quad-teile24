<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAf5mjjh7fgpx5;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('framework')]
class SalesChannelProxyPermissionsFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-f5mj-jh7f-gpx5';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.17.1';
    }
}
