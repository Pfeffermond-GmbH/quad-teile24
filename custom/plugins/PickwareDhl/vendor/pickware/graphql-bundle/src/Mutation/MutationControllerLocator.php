<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation;

use LogicException;
use Pickware\GraphqlBundle\DependencyInjection\EntityExposureCompilerPass;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * Lazy locator for mutation controller services collected by
 * {@see EntityExposureCompilerPass}.
 *
 * The compiler pass walks every registered {@see EntityExposure} and feeds
 * the union of all `customMutations()` service ids into a Symfony
 * {@see ContainerInterface} (a {@see ServiceLocator})
 * which this class wraps so callers do not need to depend on the
 * Symfony-internal locator API. The wrapper exposes a clean, type-safe
 * lookup that throws a descriptive error if a controller id is unknown,
 * which would indicate the compiler pass and the schema builder fell out
 * of sync.
 */
final class MutationControllerLocator
{
    public function __construct(private readonly ContainerInterface $services) {}

    public function get(string $serviceId): MutationController
    {
        if (!$this->services->has($serviceId)) {
            throw new LogicException(sprintf(
                'Mutation controller service "%s" was not registered with the MutationControllerLocator. '
                . 'The schema builder asked for a controller that the EntityExposureCompilerPass did not collect. '
                . 'This usually means the customMutations() entry references a different service id than the one tagged with %s.',
                $serviceId,
                'pickware.graphql.mutation_controller',
            ));
        }

        $service = $this->services->get($serviceId);
        if (!$service instanceof MutationController) {
            throw new LogicException(sprintf(
                'Mutation controller service "%s" must implement %s, got %s.',
                $serviceId,
                MutationController::class,
                $service::class,
            ));
        }

        return $service;
    }
}
