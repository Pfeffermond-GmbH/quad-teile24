<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxj2c8fw5mr6m;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('framework')]
class UserRecoveryHostPoisoningFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-xj2c-8fw5-mr6m';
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
