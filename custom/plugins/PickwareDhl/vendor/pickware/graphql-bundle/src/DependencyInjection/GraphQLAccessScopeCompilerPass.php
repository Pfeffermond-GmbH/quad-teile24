<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\DependencyInjection;

use LogicException;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeRegistry;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeRegistryFactory;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeRegistryValidator;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use ReflectionClass;
use ReflectionException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Discovers tagged {@see GraphQLAccessScope} services, validates the
 * registry up front, and registers a fully-populated
 * {@see GraphQLAccessScopeRegistry} for the runtime to consume.
 *
 * Validation runs at compile time using cheaply instantiable scope
 * implementations (no constructor arguments). Scopes that need DI dependencies
 * to compute their declarations are not supported in v1.
 */
final class GraphQLAccessScopeCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $serviceIds = array_keys($container->findTaggedServiceIds(PickwareGraphqlBundle::ACCESS_SCOPE_TAG));

        $instances = [];
        foreach ($serviceIds as $serviceId) {
            $definition = $container->findDefinition($serviceId);
            $class = $definition->getClass();
            if ($class === null || !is_subclass_of($class, GraphQLAccessScope::class)) {
                throw new LogicException(sprintf(
                    'Service "%s" tagged as %s must implement %s.',
                    $serviceId,
                    PickwareGraphqlBundle::ACCESS_SCOPE_TAG,
                    GraphQLAccessScope::class,
                ));
            }

            $instances[] = $this->instantiate($class);
        }

        // Validate up front so a misconfigured registry fails the container
        // build rather than the first GraphQL request.
        (new GraphQLAccessScopeRegistryValidator())->validate($instances);

        $this->registerRegistryDefinition($container, $serviceIds);
    }

    /**
     * @param class-string<GraphQLAccessScope> $class
     */
    private function instantiate(string $class): GraphQLAccessScope
    {
        try {
            $reflection = new ReflectionClass($class);
            if ($reflection->getConstructor()?->getNumberOfRequiredParameters() > 0) {
                throw new LogicException(sprintf(
                    'GraphQLAccessScope "%s" must be instantiable without constructor arguments '
                    . 'so the compiler pass can read its declarations.',
                    $class,
                ));
            }

            /** @var GraphQLAccessScope $instance */
            $instance = $reflection->newInstance();

            return $instance;
        } catch (ReflectionException $e) {
            throw new LogicException(sprintf(
                'GraphQLAccessScope "%s" could not be instantiated: %s',
                $class,
                $e->getMessage(),
            ), 0, $e);
        }
    }

    /**
     * @param list<string> $serviceIds
     */
    private function registerRegistryDefinition(ContainerBuilder $container, array $serviceIds): void
    {
        if (!$container->hasDefinition(GraphQLAccessScopeRegistryValidator::class)) {
            $container->setDefinition(
                GraphQLAccessScopeRegistryValidator::class,
                (new Definition(GraphQLAccessScopeRegistryValidator::class))->setPublic(false),
            );
        }

        $factory = new Definition(GraphQLAccessScopeRegistryFactory::class);
        $factory->setArguments([
            array_map(static fn(string $id): Reference => new Reference($id), $serviceIds),
            new Reference(GraphQLAccessScopeRegistryValidator::class),
        ]);
        $factory->setPublic(false);
        $container->setDefinition(GraphQLAccessScopeRegistryFactory::class, $factory);

        $registry = new Definition(GraphQLAccessScopeRegistry::class);
        $registry->setFactory([new Reference(GraphQLAccessScopeRegistryFactory::class), 'build']);
        $registry->setPublic(false);
        $container->setDefinition(GraphQLAccessScopeRegistry::class, $registry);
    }
}
