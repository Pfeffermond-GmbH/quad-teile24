<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp67w3mq7rw2g;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('discovery')]
class MediaFileExtensionValidationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-p67w-3mq7-rw2g';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.1.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.13.1';
    }
}
