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
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Shared implementation of the strict-authoring rules that mutation
 * arguments, input-object types, and input-object fields all enforce
 * the same way:
 *
 *  - duplicate `#[GraphQLDescription]` → finding (`duplicate`),
 *  - missing attribute → finding (`missing`),
 *  - empty / whitespace-only description → finding (`empty`),
 *  - otherwise return the verbatim description (string or `null` for
 *    the explicit opt-out).
 *
 * Each caller passes a `$coordinate` label (e.g. `Mutation "foo"
 * argument "bar" (App\\Foo::bar)`) and a `$subject` noun (e.g.
 * `parameter`, `class`) that is inlined into the finding sentence so
 * the message names what the author needs to fix.
 */
#[Exclude]
final class StrictDescriptionAuthoring
{
    /**
     * @param ReflectionClass<*>|ReflectionMethod|ReflectionProperty|ReflectionParameter $surface
     */
    public static function resolve(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter $surface,
        string $coordinate,
        string $subject,
        SchemaDocumentationFindingsAggregator $findings,
    ): ?string {
        $read = DescriptionResolver::read($surface);

        if ($read->kind === DescriptionAttributeKind::Duplicate) {
            $findings->add(sprintf(
                '%s: more than one #[GraphQLDescription] attribute on the %s; pick exactly one.',
                $coordinate,
                $subject,
            ));

            return null;
        }
        if ($read->kind === DescriptionAttributeKind::Absent) {
            $findings->add(sprintf(
                '%s: missing description. Attach #[GraphQLDescription(\'…\')] to the %s (or #[GraphQLDescription(null)] to explicitly opt out).',
                $coordinate,
                $subject,
            ));

            return null;
        }

        $description = $read->description;
        if ($description !== null && trim($description) === '') {
            $findings->add(sprintf(
                '%s: description is empty / whitespace. Either write a real description or pass `null` to explicitly opt out.',
                $coordinate,
            ));

            return null;
        }

        return $description;
    }
}
