<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA67992cr595f5;

use Shopware\Core\Framework\Log\Package;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Collects controllers that templates may reference through Twig `controller()`.
 *
 * Tag a service with `shopware.twig.allowed_controller` and set `controller` to `ClassName::method`, the same tag
 * core collects since the native fix, so an extension written for a fixed core also works with this plugin.
 * An action on this list is rendered as an unrouted sub-request, without that action's route access checks.
 *
 * The profiler panels that core and the Symfony Web Profiler render through `render(controller(...))` are allowed
 * in addition, when their services exist (only in the dev environment).
 *
 * @internal
 */
#[Package('framework')]
class TwigControllerAllowlistCompilerPass implements CompilerPassInterface
{
    public const ALLOWED_CONTROLLER_TAG = 'shopware.twig.allowed_controller';

    /**
     * @var array<string, list<string>>
     */
    private const PROFILER_ACTIONS = [
        'Shopware\Core\Profiling\Controller\ProfilerController' => ['explainAction'],
        'web_profiler.controller.exception_panel' => ['stylesheet', 'body'],
        'web_profiler.controller.router' => ['panelAction'],
        'web_profiler.controller.profiler' => ['searchBarAction'],
    ];

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(TwigControllerAllowlist::class)) {
            return;
        }

        $allowed = [];

        foreach (self::PROFILER_ACTIONS as $serviceId => $actions) {
            if (!$container->hasDefinition($serviceId)) {
                continue;
            }

            foreach ($actions as $action) {
                $allowed[$serviceId . '::' . $action] = true;
            }
        }

        foreach ($container->findTaggedServiceIds(self::ALLOWED_CONTROLLER_TAG) as $serviceId => $tags) {
            foreach ($tags as $tag) {
                $controller = $tag['controller'] ?? null;

                if (!\is_string($controller) || !$this->isControllerMethod(ltrim($controller, '\\'))) {
                    throw TwigControllerException::tagMissingController($serviceId);
                }

                $allowed[ltrim($controller, '\\')] = true;
            }
        }

        $container->getDefinition(TwigControllerAllowlist::class)->setArgument(0, array_keys($allowed));
    }

    private function isControllerMethod(string $controller): bool
    {
        $parts = explode('::', $controller);

        return \count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '';
    }
}
