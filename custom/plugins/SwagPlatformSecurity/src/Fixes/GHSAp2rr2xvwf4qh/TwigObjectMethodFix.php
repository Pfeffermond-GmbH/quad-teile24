<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp2rr2xvwf4qh;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Rule\ScriptRule;
use Shopware\Core\Framework\Script\Execution\ScriptEnvironmentFactory;
use Shopware\Core\Framework\Script\Execution\ScriptExecutor;
use Swag\Security\Components\AbstractSecurityFix;
use Swag\Security\Twig\CallableGuard\PatchedScriptExecutor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * @internal
 */
#[Package('framework')]
class TwigObjectMethodFix extends AbstractSecurityFix
{
    public static bool $guardLegacyRules = false;

    public static bool $guardContextMethods = true;

    public static bool $guardLegacyCallbacks = true;

    public static function getTicket(): string
    {
        return 'GHSA-p2rr-2xvw-f4qh';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.17.1';
    }

    public static function boot(ContainerInterface $container): void
    {
        if (class_exists(ScriptEnvironmentFactory::class)) {
            return;
        }

        // Older rule conditions construct their environment inline with the shared callback extension.
        self::$guardLegacyRules = true;
        if (!class_exists(ScriptRule::class, false)) {
            require_once __DIR__ . '/../../Twig/CallableGuard/ScriptRule.php';
        }
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $container->register(TwigObjectMethodExtension::class, TwigObjectMethodExtension::class)
            ->addTag('twig.extension')
            ->addTag('shopware.seo_url.twig.extension')
            ->addTag('shopware.app_script.twig.extension');

        if (!class_exists(ScriptEnvironmentFactory::class)) {
            // Install the override before container compilation can load the core rule class.
            if (!class_exists(ScriptRule::class, false)) {
                require_once __DIR__ . '/../../Twig/CallableGuard/ScriptRule.php';
            }
            $container->getDefinition(ScriptExecutor::class)->setClass(PatchedScriptExecutor::class);
        }
    }
}
