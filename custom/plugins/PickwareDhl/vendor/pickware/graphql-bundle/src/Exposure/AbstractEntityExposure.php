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

use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Sensible defaults for {@see EntityExposure} implementations. Subclasses
 * SHOULD implement {@see definition()}, {@see description()} and
 * {@see fieldDescriptions()}; the latter two now ship as soft defaults
 * (`null` / `[]`) so older subclasses still load and serve traffic.
 *
 * The strict-descriptions contract is enforced at SDL-dump time only
 * — see `pickware-graphql:dump-schema`, which fails when the aggregated
 * documentation findings are non-empty. HTTP and introspection
 * intentionally remain permissive: a subclass that has not caught up
 * with the strict-descriptions cut serves traffic with empty / missing
 * descriptions instead of crash-looping every request.
 */
#[Exclude]
abstract class AbstractEntityExposure implements EntityExposure
{
    public function description(): ?string
    {
        return null;
    }

    public function fieldDescriptions(): array
    {
        return [];
    }

    public function typeName(): ?string
    {
        return null;
    }

    public function listName(): ?string
    {
        return null;
    }

    public function hiddenFields(): array
    {
        return [];
    }

    public function allowListFields(): ?array
    {
        return null;
    }

    public function renamedFields(): array
    {
        return [];
    }

    public function fieldOverrides(): array
    {
        return [];
    }

    public function listResolver(): ?ConnectionResolver
    {
        return null;
    }

    public function readCriteriaFilters(Context $context): array
    {
        return [];
    }

    public function flattenExtensions(): array
    {
        return [];
    }

    public function eagerLoadAssociations(): array
    {
        return [];
    }

    public function nonFilterableFields(): array
    {
        return [];
    }

    public function defaultSort(): array
    {
        return [];
    }

    public function keysetSort(): ?KeysetSpec
    {
        return null;
    }

    public function customMutations(): array
    {
        return [];
    }

    public function deprecatedFields(): array
    {
        return [];
    }

    public function readAccessScopes(): array
    {
        return [];
    }

    public function addedScalarFields(): array
    {
        return [];
    }

    public function addedConnectionFields(): array
    {
        return [];
    }

    public function addedToOneAssociationFields(): array
    {
        return [];
    }

    public function hiddenFieldsIn(GraphQlDeployment $deployment): array
    {
        return [];
    }

    public function sinceVersion(): ?GraphQlApiVersion
    {
        return null;
    }

    public function removedInVersion(): ?GraphQlApiVersion
    {
        return null;
    }

    public function fieldSinceVersions(): array
    {
        return [];
    }

    public function fieldRemovedInVersions(): array
    {
        return [];
    }
}
