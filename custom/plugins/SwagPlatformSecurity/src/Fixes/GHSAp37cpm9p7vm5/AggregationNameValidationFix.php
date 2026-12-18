<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp37cpm9p7vm5;

use Swag\Security\Components\AbstractSecurityFix;

class AggregationNameValidationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-p37c-pm9p-7vm5';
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
