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

use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\EntityExposureExtension;
use Pickware\GraphqlBundle\Exposure\EntityExposureRegistry;
use Pickware\GraphqlBundle\Exposure\InlinedAssociationExposureExtension;

/**
 * Materializes the {@see EntityExposureRegistry} from the tagged services
 * collected by {@see EntityExposureCompilerPass}.
 *
 * Kept separate from the compiler pass so the merge logic remains testable
 * outside the container compilation lifecycle.
 */
final class EntityExposureRegistryFactory
{
    /**
     * @param iterable<EntityExposure> $exposures
     * @param iterable<EntityExposureExtension> $extensions
     * @param iterable<InlinedAssociationExposureExtension> $inlinedAssociationExtensions
     */
    public function __construct(
        private readonly iterable $exposures,
        private readonly iterable $extensions,
        private readonly iterable $inlinedAssociationExtensions = [],
    ) {}

    public function build(): EntityExposureRegistry
    {
        $exposuresByDefinition = [];
        foreach ($this->exposures as $exposure) {
            $exposuresByDefinition[$exposure->definition()] = $exposure;
        }

        $extensionsByDefinition = [];
        foreach ($this->extensions as $extension) {
            $extensionsByDefinition[$extension->targetDefinition()][] = $extension;
        }

        $inlinedAssociationExtensionsByDefinition = [];
        foreach ($this->inlinedAssociationExtensions as $inlinedExtension) {
            $inlinedAssociationExtensionsByDefinition[$inlinedExtension->targetDefinition()][] = $inlinedExtension;
        }

        return new EntityExposureRegistry(
            $exposuresByDefinition,
            $extensionsByDefinition,
            $inlinedAssociationExtensionsByDefinition,
        );
    }
}
