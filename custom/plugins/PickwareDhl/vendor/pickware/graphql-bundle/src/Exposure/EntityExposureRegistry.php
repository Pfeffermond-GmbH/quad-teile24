<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Exposure;

use Pickware\GraphqlBundle\DependencyInjection\EntityExposureCompilerPass;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Read-only catalog of all {@see EntityExposure}s plus their
 * {@see EntityExposureExtension}s and
 * {@see InlinedAssociationExposureExtension}s, populated by
 * {@see EntityExposureCompilerPass}.
 *
 * The schema builder (Milestone 2) consumes this registry; the runtime never
 * mutates it.
 */
#[Exclude]
final class EntityExposureRegistry
{
    /**
     * @param array<class-string<EntityDefinition<Entity>>, EntityExposure> $exposuresByDefinition
     * @param array<class-string<EntityDefinition<Entity>>, list<EntityExposureExtension>> $extensionsByDefinition
     * @param array<class-string<EntityDefinition<Entity>>, list<InlinedAssociationExposureExtension>> $inlinedAssociationExtensionsByDefinition
     *        Keyed by the *target* definition (entity A), not the inlined entity (entity B).
     */
    public function __construct(
        private readonly array $exposuresByDefinition,
        private readonly array $extensionsByDefinition,
        private readonly array $inlinedAssociationExtensionsByDefinition = [],
    ) {}

    /**
     * @return array<class-string<EntityDefinition<Entity>>, EntityExposure>
     */
    public function exposures(): array
    {
        return $this->exposuresByDefinition;
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definition
     * @return list<EntityExposureExtension>
     */
    public function extensionsFor(string $definition): array
    {
        return $this->extensionsByDefinition[$definition] ?? [];
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $targetDefinition
     * @return list<InlinedAssociationExposureExtension>
     */
    public function inlinedAssociationExtensionsFor(string $targetDefinition): array
    {
        return $this->inlinedAssociationExtensionsByDefinition[$targetDefinition] ?? [];
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definition
     */
    public function exposureFor(string $definition): ?EntityExposure
    {
        return $this->exposuresByDefinition[$definition] ?? null;
    }
}
