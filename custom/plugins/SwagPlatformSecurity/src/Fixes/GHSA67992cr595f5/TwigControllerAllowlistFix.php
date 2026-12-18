<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA67992cr595f5;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Routing\RouteScopeListener;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Templates could use `render(controller(...))` and fragment URLs to call any PHP function, service method, or
 * controller action, skipping route and access checks.
 *
 * - Twig `controller()` only accepts actions on an allowlist, collected from the service tag
 *   `shopware.twig.allowed_controller` (the same tag core uses since the native fix),
 * - privileged request attributes are stripped from template-built references,
 * - `render()`, `render_*()`, and `fragment_uri()` rebuild every controller reference through the allowlist again,
 *   also the `alt` option, and reject fragment URLs,
 * - on the fragment path, a request listener enforces the same allowlist at kernel level,
 * - the route scope listener skips a fragment request that this listener accepted.
 */
#[Package('framework')]
class TwigControllerAllowlistFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-6799-2cr5-95f5';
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
        // Registered here and not in the service config: an inactive fix's services are removed after the Twig
        // bundle collected its extensions and runtimes, which would leave the `twig` service with a dangling reference.
        $container->register(TwigControllerAllowlist::class, TwigControllerAllowlist::class)
            ->setArguments([[]]);

        $container->register(TwigControllerExtension::class, TwigControllerExtension::class)
            ->setArguments([new Reference(TwigControllerAllowlist::class)])
            ->addTag('twig.extension');

        $container->register(TwigFragmentRuntime::class, TwigFragmentRuntime::class)
            ->setArguments([
                new Reference('twig.runtime.httpkernel'),
                new Reference(TwigControllerAllowlist::class),
                '%fragment.path%',
            ])
            ->addTag('twig.runtime');

        $container->register(TwigFragmentAllowlistListener::class, TwigFragmentAllowlistListener::class)
            ->setArguments([
                new Reference(TwigControllerAllowlist::class),
                '%fragment.path%',
            ])
            ->addTag('kernel.event_subscriber');

        $container->getDefinition(RouteScopeListener::class)
            ->setClass(PatchedRouteScopeListener::class);

        $container->addCompilerPass(new TwigControllerAllowlistCompilerPass());
    }
}
