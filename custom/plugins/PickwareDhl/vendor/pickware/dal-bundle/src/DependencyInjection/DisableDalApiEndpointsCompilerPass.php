<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle\DependencyInjection;

use LogicException;
use Pickware\DalBundle\CrudApiWriteGuard;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableCrudApiWrites;
use Pickware\DalBundle\DisableDalApiEndpoints;
use Pickware\DalBundle\DisabledDalApiEndpointSubscriber;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class DisableDalApiEndpointsCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has(DisabledDalApiEndpointSubscriber::class)) {
            return;
        }

        $disabledEndpointsPerEntity = [];
        $disabledCrudApiWritesPerEntity = [];

        $entityDefinitionServiceIds = array_keys(
            $container->findTaggedServiceIds('shopware.entity.definition'),
        );

        foreach ($entityDefinitionServiceIds as $serviceId) {
            if (!$container->has($serviceId)) {
                continue;
            }
            $serviceDefinition = $container->getDefinition($serviceId);
            if ($serviceDefinition->isAbstract()) {
                continue;
            }
            $class = $serviceDefinition->getClass() ?? $serviceId;
            if (!class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            $endpointAttributes = $reflection->getAttributes(DisableDalApiEndpoints::class);
            $crudApiWriteAttributes = $reflection->getAttributes(DisableCrudApiWrites::class);
            if (empty($endpointAttributes) && empty($crudApiWriteAttributes)) {
                continue;
            }
            if (!empty($endpointAttributes) && !empty($crudApiWriteAttributes)) {
                throw new LogicException(sprintf(
                    'Class "%s" is annotated with both #[%s] and #[%s]. Use only #[%s].',
                    $class,
                    DisableDalApiEndpoints::class,
                    DisableCrudApiWrites::class,
                    DisableCrudApiWrites::class,
                ));
            }

            if (!$reflection->hasConstant('ENTITY_NAME')) {
                throw new LogicException(sprintf(
                    'Class "%s" is annotated with #[%s] but does not define an ENTITY_NAME constant.',
                    $class,
                    empty($crudApiWriteAttributes) ? DisableDalApiEndpoints::class : DisableCrudApiWrites::class,
                ));
            }
            $entityName = $reflection->getConstant('ENTITY_NAME');
            if (!is_string($entityName) || $entityName === '') {
                continue;
            }

            $attribute = ($crudApiWriteAttributes[0] ?? $endpointAttributes[0])->newInstance();
            $disabledMethods = array_map(static fn(DalApiEndpointMethod $method) => $method->value, $attribute->methods);
            $disabledEndpointsPerEntity[$entityName] = $disabledMethods;
            if ($attribute instanceof DisableCrudApiWrites) {
                $disabledCrudApiWritesPerEntity[$entityName] = $disabledMethods;
            }
        }

        $container
            ->getDefinition(DisabledDalApiEndpointSubscriber::class)
            ->setArgument('$disabledEndpointsPerEntity', $disabledEndpointsPerEntity)
            ->setArgument('$disabledCrudApiWritesPerEntity', $disabledCrudApiWritesPerEntity);

        if ($container->has(CrudApiWriteGuard::class)) {
            $container
                ->getDefinition(CrudApiWriteGuard::class)
                ->setArgument('$disabledMethodsPerEntity', $disabledCrudApiWritesPerEntity);
        }
    }
}
