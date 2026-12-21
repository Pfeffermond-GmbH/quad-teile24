<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Query;

use Pickware\GraphqlBundle\Pagination\PageInfo;

/**
 * Marker interface for `final readonly` PHP DTOs that a {@see QueryController} method returns. The
 * {@see OutputObjectTypeRegistry} derives a GraphQL object type from each implementing class at schema-build time:
 *
 *  - The GraphQL type name is the unqualified PHP class name, which no type of the entity exposures may have.
 *  - Every public property becomes a field of the same name. Supported property types are `string`, `int`, `float`,
 *    `bool`, `\DateTimeInterface`, backed enums, the Relay {@see PageInfo} and other {@see GraphQLOutputObject} classes;
 *    nullability follows the PHP type. A page of rows is a Relay connection: an output object with `edges` (output
 *    objects with `cursor` and `node`) and `pageInfo`.
 *  - No property is named `id`: Relay stores every object with an `id` under that value, whatever its type.
 *  - The class and every public property need a `#[GraphQLDescription]`.
 */
interface GraphQLOutputObject {}
