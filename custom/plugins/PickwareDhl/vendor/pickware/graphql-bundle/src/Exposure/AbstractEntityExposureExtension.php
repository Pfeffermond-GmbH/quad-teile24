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
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Sensible defaults for {@see EntityExposureExtension} implementations.
 * Subclasses SHOULD implement {@see targetDefinition()} and
 * {@see fieldDescriptions()}; the latter now ships as a soft default
 * (`[]`) so older subclasses still load and serve traffic.
 *
 * The strict-descriptions contract is enforced at SDL-dump time only
 * — see `pickware-graphql:dump-schema`, which fails when the aggregated
 * documentation findings are non-empty. HTTP and introspection
 * intentionally remain permissive: a subclass that has not caught up
 * with the strict-descriptions cut serves traffic with empty / missing
 * descriptions instead of crash-looping every request.
 */
#[Exclude]
abstract class AbstractEntityExposureExtension implements EntityExposureExtension
{
    public function fieldDescriptions(): array
    {
        return [];
    }

    public function flattenExtensions(): array
    {
        return [];
    }

    public function renamedFields(): array
    {
        return [];
    }

    public function fieldOverrides(): array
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

    public function hiddenFieldsIn(GraphQlDeployment $deployment): array
    {
        return [];
    }

    public function customMutations(): array
    {
        return [];
    }
}
