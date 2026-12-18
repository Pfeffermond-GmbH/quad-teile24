<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA3q8x6fc95428;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('discovery')]
class MediaPathWriteProtectionFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-3q8x-6fc9-5428';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.16.1';
    }
}
