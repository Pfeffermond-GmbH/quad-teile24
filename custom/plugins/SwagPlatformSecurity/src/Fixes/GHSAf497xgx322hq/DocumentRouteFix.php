<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAf497xgx322hq;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('after-sales')]
class DocumentRouteFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-f497-xgx3-22hq';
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
