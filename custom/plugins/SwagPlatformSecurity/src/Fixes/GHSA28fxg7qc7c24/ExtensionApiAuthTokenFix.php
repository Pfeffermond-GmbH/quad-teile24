<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA28fxg7qc7c24;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;

/**
 * The fix itself lives in the Administration, see `src/Resources/app/administration/src/init/extension-api-auth-token.init.js`
 */
#[Package('framework')]
class ExtensionApiAuthTokenFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-28fx-g7qc-7c24';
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
