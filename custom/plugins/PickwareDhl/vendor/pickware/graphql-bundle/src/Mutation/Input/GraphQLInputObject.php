<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation\Input;

use Pickware\GraphqlBundle\Schema\EnumTypeRegistry;

/**
 * Marker interface for `final readonly` PHP DTOs that the framework
 * auto-derives into GraphQL `input` types at schema-build time.
 *
 * Conventions enforced by {@see InputObjectTypeRegistry}:
 *
 *  - The implementing class MUST have a single public constructor whose
 *    parameters become the GraphQL input fields (one per parameter).
 *  - Parameter PHP types are mapped 1:1 to GraphQL types:
 *    `string` → `String`, `int` → `Int`, `float` → `Float`,
 *    `bool` → `Boolean`, `\DateTimeInterface` → `DateTime`, backed
 *    enums → the shared `EnumType` minted by
 *    {@see EnumTypeRegistry} (hydrated
 *    back into the PHP enum case), and any other class implementing
 *    {@see GraphQLInputObject} → that input object type. Nullability
 *    follows the PHP type (`?T` → nullable).
 *    Defaults follow `= null` / `= 'foo'` / `= 0`.
 *  - Lists (of input objects, backed enums, or scalars) are declared
 *    with the {@see ArrayOf} attribute on an `array` parameter; PHPDoc
 *    is not parsed.
 *  - The GraphQL type name is the unqualified PHP class name (so
 *    `App\Foo\BarInput` produces the GraphQL type `BarInput`). The
 *    registry rejects collisions across PHP classes.
 *  - Class identity equals GraphQL input type identity: every mutation
 *    that references the same DTO class shares the same input type.
 *
 * The framework does NOT validate the hydrated DTO. Mutations are thin
 * wrappers around services that already validate.
 */
interface GraphQLInputObject {}
