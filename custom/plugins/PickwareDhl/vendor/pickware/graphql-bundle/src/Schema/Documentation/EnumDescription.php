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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Immutable value object describing one enum type and every one of its
 * cases. Used as the return shape of {@see EnumDescriptionProvider} so
 * external (non-Pickware) backed-enum classes — which we cannot mark up
 * with {@see GraphQLDescription} attributes — can still satisfy the
 * schema-build-time strictness check.
 *
 * Owned (Pickware-authored) enums are documented via attributes on the
 * enum class and on each case; they never produce an `EnumDescription`
 * instance.
 *
 * Semantics:
 *
 *  - `typeDescription` is either a non-empty string emitted as the enum
 *    type's GraphQL description, or `null` for the explicit "no
 *    description" opt-out. Both satisfy enforcement.
 *  - `caseDescriptions` MUST cover every case of the enum returned by
 *    {@see EnumDescriptionProvider::describe()}. Missing case keys and
 *    extra case keys (a case removed upstream) both surface as schema-
 *    build errors. Each value is either a non-empty description string
 *    or `null` for the explicit opt-out.
 */
#[Exclude]
final class EnumDescription
{
    /**
     * @param array<string, ?string> $caseDescriptions PHP case name (e.g.
     *        `WarehouseStatus::Active`'s case name is `Active`) mapped to
     *        the description string or `null` for the explicit opt-out.
     */
    public function __construct(
        public readonly ?string $typeDescription,
        public readonly array $caseDescriptions,
    ) {}
}
