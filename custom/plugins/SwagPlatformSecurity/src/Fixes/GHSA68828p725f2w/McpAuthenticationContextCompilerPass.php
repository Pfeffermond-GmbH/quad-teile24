<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA68828p725f2w;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Mcp\Context\McpContextProvider;
use Shopware\Core\Framework\Mcp\Context\StoreApiMcpContextProvider;
use Shopware\Core\Framework\Mcp\Resource\CurrencyListResource;
use Shopware\Core\Framework\Mcp\Resource\LanguageListResource;
use Shopware\Core\Framework\Mcp\Resource\SalesChannelListResource;
use Shopware\Core\Framework\Mcp\Resource\StateMachineResource;
use Symfony\AI\McpBundle\Routing\RouteLoader;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @internal
 */
#[Package('framework')]
class McpAuthenticationContextCompilerPass implements CompilerPassInterface
{
    private const ROUTE_LOADER_SERVICE_ID = 'mcp.server.route_loader';

    /**
     * @var list<class-string>
     */
    private const DAL_RESOURCE_SERVICES = [
        SalesChannelListResource::class,
        CurrencyListResource::class,
        LanguageListResource::class,
        StateMachineResource::class,
    ];

    public function process(ContainerBuilder $container): void
    {
        foreach ($this->findRouteLoaderDefinitions($container) as $serviceId => $definition) {
            if (!$this->disableBundleHttpRoutes($definition)) {
                // Fail closed: an unknown loader shape would leave the unauthenticated MCP HTTP route registered.
                throw new \LogicException(\sprintf(
                    'Service "%s" is registered but its MCP HTTP transport could not be neutralised.',
                    $serviceId,
                ));
            }
        }

        if ($container->hasDefinition(McpContextProvider::class)) {
            $container->getDefinition(McpContextProvider::class)
                ->setClass(PatchedMcpContextProvider::class);

            foreach (self::DAL_RESOURCE_SERVICES as $resourceService) {
                $this->wrapResourceRepository($container, $resourceService);
            }
        }

        if ($container->hasDefinition(StoreApiMcpContextProvider::class)) {
            $container->getDefinition(StoreApiMcpContextProvider::class)
                ->setClass(PatchedStoreApiMcpContextProvider::class);
        }
    }

    /**
     * Without a route loader no MCP HTTP route can be registered, so an empty result needs no action.
     *
     * @return array<string, Definition>
     */
    private function findRouteLoaderDefinitions(ContainerBuilder $container): array
    {
        $loaders = [];

        foreach ($container->getDefinitions() as $serviceId => $definition) {
            // Matching the class too catches the loader if the bundle registers it under another service id.
            if ($serviceId === self::ROUTE_LOADER_SERVICE_ID || $definition->getClass() === RouteLoader::class) {
                $loaders[$serviceId] = $definition;
            }
        }

        return $loaders;
    }

    private function disableBundleHttpRoutes(Definition $definition): bool
    {
        $arguments = $definition->getArguments();

        if (\array_key_exists('$servers', $arguments)) {
            $definition->replaceArgument('$servers', []);

            return true;
        }

        if (\array_key_exists('$httpTransportEnabled', $arguments)) {
            $definition->replaceArgument('$httpTransportEnabled', false);

            return true;
        }

        if (!\array_key_exists(0, $arguments)) {
            return false;
        }

        $firstArgument = $arguments[0];

        // symfony/mcp-bundle >= 0.13 takes `array $servers` as argument 0.
        if (\is_array($firstArgument)) {
            $definition->replaceArgument(0, []);

            return true;
        }

        // symfony/mcp-bundle <= 0.12 takes `bool $httpTransportEnabled` as argument 0.
        if (\is_bool($firstArgument)) {
            $definition->replaceArgument(0, false);

            return true;
        }

        $class = $definition->getClass();
        if (!\is_string($class) || !class_exists($class) || !method_exists($class, '__construct')) {
            return false;
        }

        $parameters = (new \ReflectionMethod($class, '__construct'))->getParameters();
        if ($parameters === []) {
            return false;
        }

        $firstType = $parameters[0]->getType();
        if (!$firstType instanceof \ReflectionNamedType) {
            return false;
        }

        if ($firstType->getName() === 'array') {
            $definition->replaceArgument(0, []);

            return true;
        }

        if ($firstType->getName() === 'bool') {
            $definition->replaceArgument(0, false);

            return true;
        }

        return false;
    }

    private function wrapResourceRepository(ContainerBuilder $container, string $resourceService): void
    {
        if (!$container->hasDefinition($resourceService)) {
            return;
        }

        $definition = $container->getDefinition($resourceService);
        $repositoryKey = $this->resolveRepositoryArgumentKey($definition);
        if ($repositoryKey === null) {
            // Fail closed: an unwrapped resource would query with Context::createDefaultContext().
            throw new \LogicException(\sprintf(
                'Could not locate the repository argument of MCP resource "%s" to enforce the authenticated context.',
                $resourceService,
            ));
        }

        $repositoryArgument = $definition->getArgument($repositoryKey);
        if ($repositoryArgument instanceof Definition && $repositoryArgument->getClass() === McpContextEnforcingEntityRepository::class) {
            return;
        }

        $definition->replaceArgument($repositoryKey, new Definition(McpContextEnforcingEntityRepository::class, [
            $repositoryArgument,
            new Reference(McpContextProvider::class),
        ]));
    }

    private function resolveRepositoryArgumentKey(Definition $definition): int|string|null
    {
        $arguments = $definition->getArguments();

        if (\array_key_exists(0, $arguments)) {
            return 0;
        }

        foreach (array_keys($arguments) as $key) {
            if (\is_string($key) && (str_ends_with($key, 'Repository') || $key === '$repository')) {
                return $key;
            }
        }

        return null;
    }
}
