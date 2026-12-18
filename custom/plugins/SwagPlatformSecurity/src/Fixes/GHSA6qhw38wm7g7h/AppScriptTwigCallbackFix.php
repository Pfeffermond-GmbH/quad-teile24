<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA6qhw38wm7g7h;

use Shopware\Core\Content\Seo\SeoUrlTwigFactory;
use Shopware\Core\Framework\Adapter\Twig\SecurityExtension;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Rule\ScriptRule;
use Shopware\Core\Framework\Script\Execution\ScriptEnvironmentFactory;
use Shopware\Core\Framework\Script\Execution\ScriptExecutor;
use Swag\Security\Components\AbstractSecurityFix;
use Swag\Security\Twig\CallableGuard\PatchedScriptExecutor;
use Swag\Security\Twig\CallableGuard\PatchedSecurityExtension;
use Swag\Security\Twig\CallableGuard\PatchedSeoUrlTwigFactory;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Extends the map/filter/reduce/sort guard (GHSA-7cw6-7h3h-v8pf) to the remaining callable paths:
 * the "find" filter and the "has some"/"has every" operators, which still executed arbitrary string
 * callables in the non-sandboxed App Script environment. Both fixes swap the same services to the
 * shared patched classes; they only differ in the version range they cover.
 */
#[Package('framework')]
class AppScriptTwigCallbackFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-6qhw-38wm-7g7h';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        // Below 6.7.6.1 the same services are swapped by GHSA-7cw6-7h3h-v8pf, which ships its own
        // core-namespaced ScriptRule. Both fixes cannot be active at once, so this fix starts where
        // that one stops applying. The shared patched classes already cover find/has in that range.
        return '6.7.6.1';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.13.1';
    }

    public static function boot(ContainerInterface $container): void
    {
        // Since 6.7.8.0 the rule twig env is built by ScriptEnvironmentFactory from the tagged
        // SecurityExtension service, so swapping that service (see buildContainer) already guards it.
        // The core-namespaced ScriptRule override is only needed on the older inline-env architecture.
        if (class_exists(ScriptEnvironmentFactory::class)) {
            return;
        }

        // Outside CI execution, the class shouldn't be loaded yet, therefore we can override it with manual require
        if (class_exists(ScriptRule::class, false) === false) {
            // The class is created inline, so we need to overwrite the definition with a manual require here
            require_once __DIR__ . '/../../Twig/CallableGuard/ScriptRule.php';
        }
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        $definition = $container->getDefinition(SecurityExtension::class);
        $definition->setClass(PatchedSecurityExtension::class);

        if (!class_exists(ScriptEnvironmentFactory::class)) {
            $seoUrlTwigFactoryDefinition = $container->getDefinition(SeoUrlTwigFactory::class);
            $seoUrlTwigFactoryDefinition->setClass(PatchedSeoUrlTwigFactory::class);

            $scriptExecutorDefinition = $container->getDefinition(ScriptExecutor::class);
            $scriptExecutorDefinition->setClass(PatchedScriptExecutor::class);
        }
    }
}
