<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfmvh847r3hmq;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('framework')]
class AggregationFieldPathValidationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-fmvh-847r-3hmq';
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
