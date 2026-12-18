<?php declare(strict_types=1);

namespace Swag\Security\Components;

use Shopware\Core\Framework\Log\Package;
use Swag\PayPal\SecurityAdvisories;
use Swag\PayPal\SwagPayPal;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * @internal
 */
#[Package('framework')]
abstract class AbstractPayPalSecurityFix extends AbstractSecurityFix
{
    public static function isValidForVersion(string $version): bool
    {
        if (!parent::isValidForVersion($version) || !\class_exists(SwagPayPal::class)) {
            return false;
        }

        return !\class_exists(SecurityAdvisories::class) || !SecurityAdvisories::isFixed(static::getTicket());
    }

    /**
     * The PayPal classes stay autoloadable while the plugin is installed but inactive, so isValidForVersion() still
     * succeeds in that case. Check this before registering anything that relies on PayPal being loaded.
     *
     * Not preferred: check for the PayPal service definitions a fix depends on instead, as only those tell whether the fix can be applied.
     */
    protected static function isPayPalPluginActive(ContainerInterface $container): bool
    {
        $activePlugins = $container->getParameter('kernel.active_plugins');

        return \is_array($activePlugins) && \array_key_exists(SwagPayPal::class, $activePlugins);
    }
}
