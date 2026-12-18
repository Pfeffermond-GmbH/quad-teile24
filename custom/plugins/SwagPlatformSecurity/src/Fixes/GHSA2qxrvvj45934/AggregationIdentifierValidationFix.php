<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA2qxrvvj45934;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('framework')]
class AggregationIdentifierValidationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-2qxr-vvj4-5934';
    }

    public static function getAdvisories(): array
    {
        return [
            'GHSA-2qxr-vvj4-5934',
            'GHSA-4frp-8844-m589',
        ];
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
