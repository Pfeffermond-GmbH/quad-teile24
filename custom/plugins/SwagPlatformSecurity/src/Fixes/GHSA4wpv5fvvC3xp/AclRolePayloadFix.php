<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4wpv5fvvC3xp;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('fundamentals@framework')]
class AclRolePayloadFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-4wpv-5fvv-c3xp';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.13.1';
    }
}
