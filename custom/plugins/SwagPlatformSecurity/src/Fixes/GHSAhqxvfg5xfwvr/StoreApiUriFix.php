<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAhqxvfg5xfwvr;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Store\Services\FirstRunWizardClient;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The Store API base URL is read from the system config, which the system config APIs can change.
 * A changed base URL decides which file the license domain verification writes to the public filesystem.
 * Like the native fix, the URL becomes static configuration and the verification file is validated before it is written.
 *
 * @internal
 */
#[Package('checkout')]
class StoreApiUriFix extends AbstractSecurityFix implements CompilerPassInterface
{
    final public const STORE_API_URI_KEY = 'core.store.apiUri';

    final public const STORE_API_URI = 'https://api.shopware.com';

    public static function getTicket(): string
    {
        return 'GHSA-hqxv-fg5x-fwvr';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.17.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $container->getDefinition(FirstRunWizardClient::class)
            ->setClass(VerifiedFirstRunWizardClient::class);

        // The static system configuration only exists after the extensions have loaded.
        $container->addCompilerPass(new self(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 100);
    }

    /**
     * Mirrors the native `shopware.system_config.default` entry, a value configured by the project is kept.
     */
    public function process(ContainerBuilder $container): void
    {
        $systemConfig = $container->getParameter('shopware.system_config');
        \assert(\is_array($systemConfig));

        $default = $systemConfig['default'] ?? [];
        \assert(\is_array($default));

        if (\array_key_exists(self::STORE_API_URI_KEY, $default)) {
            return;
        }

        $default[self::STORE_API_URI_KEY] = self::STORE_API_URI;
        $systemConfig['default'] = $default;

        $container->setParameter('shopware.system_config', $systemConfig);

        if ($container->hasParameter('shopware.system_config.default')) {
            $container->setParameter('shopware.system_config.default', $default);
        }
    }
}
