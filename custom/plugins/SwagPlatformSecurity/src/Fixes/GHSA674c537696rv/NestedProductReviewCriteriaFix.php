<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA674c537696rv;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('inventory')]
class NestedProductReviewCriteriaFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-674c-5376-96rv';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        // every 6.7 release returns early from
        // SalesChannelProductDefinition::processCriteria on a nested criteria
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.13.1';
    }
}
