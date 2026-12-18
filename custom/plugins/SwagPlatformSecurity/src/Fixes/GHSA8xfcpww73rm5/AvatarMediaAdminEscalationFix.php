<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8xfcpww73rm5;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('fundamentals@framework')]
class AvatarMediaAdminEscalationFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-8xfc-pww7-3rm5';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.14.1';
    }
}
