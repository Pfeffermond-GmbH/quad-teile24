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

use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;

/**
 * Reads {@see GraphQLDescription} attributes off arbitrary reflection
 * surfaces. Centralised so every consumer (enum registry, mutation
 * factory, input-object registry, resolver wiring) handles the
 * "explicit `null` opt-out vs. nothing-at-all" distinction the same way.
 *
 * Returns a {@see DescriptionAttribute}:
 *  - kind = {@see DescriptionAttributeKind::Attribute}: the surface
 *    carries exactly one `#[GraphQLDescription]`. The `description`
 *    property holds the verbatim attribute value (string or `null`
 *    opt-out). Both satisfy strictness.
 *  - kind = {@see DescriptionAttributeKind::Absent}: no attribute
 *    present. Strictness is not satisfied (unless another source — e.g.
 *    an {@see EnumDescriptionProvider} — supplies one).
 *  - kind = {@see DescriptionAttributeKind::Duplicate}: more than one
 *    `#[GraphQLDescription]` on the same surface. Always a build error;
 *    callers report it as a finding.
 *
 * The helper deliberately does not throw on duplicates so the schema
 * builder can collect every offender in one aggregated
 * {@see SchemaDocumentationException} pass.
 */
final class DescriptionResolver
{
    /**
     * @param ReflectionClass<*>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $surface
     */
    public static function read(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $surface,
    ): DescriptionAttribute {
        $attributes = $surface->getAttributes(GraphQLDescription::class);
        if ($attributes === []) {
            return DescriptionAttribute::absent();
        }
        if (count($attributes) > 1) {
            return DescriptionAttribute::duplicate();
        }

        return DescriptionAttribute::attribute($attributes[0]->newInstance()->description);
    }
}
