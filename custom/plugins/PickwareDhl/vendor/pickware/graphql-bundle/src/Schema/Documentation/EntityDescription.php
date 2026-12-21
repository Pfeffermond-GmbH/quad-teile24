<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Documentation;

use Pickware\GraphqlBundle\Schema\EntityTypeBuilder;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Immutable result of {@see EntityDescriptionResolution::resolve()}:
 * the type-level description plus a per-public-field-name description
 * map. Consumed by {@see EntityTypeBuilder}
 * when assembling the entity's webonyx ObjectType.
 *
 * `null` values mean the explicit "no description" opt-out — emit no
 * `description` key on that slot rather than `description: ''`.
 *
 * Missing keys in {@see $fieldDescriptions} for emitted scalar fields
 * are not possible by construction:
 * {@see EntityDescriptionResolution::resolve()} guarantees that the
 * returned map has exactly one entry per emitted scalar / added-scalar
 * / resolver field. Associations and the synthesised `id` field are
 * never present in the map (associations are silent; `id` is
 * framework-canned in EntityTypeBuilder itself).
 */
#[Exclude]
final class EntityDescription
{
    /**
     * @param array<string, ?string> $fieldDescriptions
     */
    public function __construct(
        public readonly ?string $typeDescription,
        public readonly array $fieldDescriptions,
    ) {}
}
