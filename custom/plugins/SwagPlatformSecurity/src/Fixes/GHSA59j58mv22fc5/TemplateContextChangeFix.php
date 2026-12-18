<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\DataAbstractionLayer\Facade\RepositoryFacadeHookFactory;
use Shopware\Core\Framework\DataAbstractionLayer\Facade\RepositoryWriterFacadeHookFactory;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Script\Execution\ScriptEnvironmentFactory;
use Shopware\Core\Framework\Script\Execution\ScriptExecutor;
use Swag\Security\Components\AbstractSecurityFix;
use Swag\Security\Twig\CallableGuard\PatchedScriptExecutor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Templates could change the request context through method calls: a setter on `context`, a scope switch with an
 * arrow function, or a setter on the request. App scripts could change the context of a repository result and have
 * every later repository or writer call reuse it.
 *
 * Two parts:
 * - every attribute access in a template goes through {@see TemplateContextGuard}, which denies the methods that
 *   change a request context or the request before the call happens (see {@see TemplateContextGuardExtension}),
 * - the `repository` and `writer` script services build a fresh app context for every call instead of sharing one.
 */
#[Package('framework')]
class TemplateContextChangeFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-59j5-8mv2-2fc5';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.0.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.16.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        // Registered here and not in the service config: an inactive fix's services are removed after the Twig
        // bundle collected its extensions, which would leave the `twig` service with a dangling reference.
        $container->register(TemplateContextGuardExtension::class, TemplateContextGuardExtension::class)
            ->addTag('twig.extension')
            ->addTag('shopware.seo_url.twig.extension')
            ->addTag('shopware.app_script.twig.extension');

        // Before 6.7.8.0 the executor builds the app script environment inline, so the tag above does not reach it.
        if (!class_exists(ScriptEnvironmentFactory::class)) {
            $container->getDefinition(ScriptExecutor::class)->setClass(PatchedScriptExecutor::class);
        }

        $container->getDefinition(RepositoryFacadeHookFactory::class)
            ->setClass(ContextIsolatingRepositoryFacadeHookFactory::class)
            ->addArgument(new Reference(Connection::class));

        $container->getDefinition(RepositoryWriterFacadeHookFactory::class)
            ->setClass(ContextIsolatingRepositoryWriterFacadeHookFactory::class)
            ->addArgument(new Reference(Connection::class));
    }
}
