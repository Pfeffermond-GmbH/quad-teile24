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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Sensible defaults for {@see InlinedAssociationExposureExtension}
 * implementations. Subclasses MUST implement {@see definition()},
 * {@see targetDefinition()} and {@see associationPropertyName()};
 * everything else has a non-restrictive default so an inlining
 * extension only declares what it actually customises.
 *
 * {@see fieldNamePrefix()} defaults to the empty string: combined with
 * {@see allowListFields()} that is enough to pin a small, collision-free
 * inlined surface (e.g. a single `shippedQuantity`) without bolting a
 * synthetic prefix onto every field name.
 */
#[Exclude]
abstract class AbstractInlinedAssociationExposureExtension implements InlinedAssociationExposureExtension
{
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

    public function deprecatedFields(): array
    {
        return [];
    }

    public function fieldSinceVersions(): array
    {
        return [];
    }

    public function fieldRemovedInVersions(): array
    {
        return [];
    }

    public function fieldNamePrefix(): string
    {
        return '';
    }
}
