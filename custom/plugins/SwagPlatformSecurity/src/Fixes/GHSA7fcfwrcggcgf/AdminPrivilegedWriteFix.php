<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA7fcfwrcggcgf;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

#[Package('framework')]
class AdminPrivilegedWriteFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-7fcf-wrcg-gcgf';
    }

    public static function getAdvisories(): array
    {
        return [
            'GHSA-7fcf-wrcg-gcgf',
            'GHSA-78cc-f47c-q89h',
        ];
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.17.1';
    }
}
