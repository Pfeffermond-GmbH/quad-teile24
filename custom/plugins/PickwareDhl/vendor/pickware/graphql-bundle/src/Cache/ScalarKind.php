<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Cache;

use GraphQL\Type\Definition\Type;
use Pickware\GraphqlBundle\Query\GraphQLOutputObject;
use Pickware\GraphqlBundle\Query\OutputObjectTypeRegistry;
use Pickware\GraphqlBundle\Schema\DalFieldMapper;
use Pickware\GraphqlBundle\Schema\EnumTypeRegistry;
use Pickware\GraphqlBundle\Schema\PriceObjectType;

/**
 * Stable identifiers for every GraphQL type a non-association DAL field
 * is emitted under ({@see DalFieldMapper}). Most are scalars; `Enum` and
 * `PriceCollection` are the two payloads whose shape the DAL pins down
 * precisely enough to publish as a named type instead.
 *
 * Stored inside {@see FieldBlueprint} so the compiled schema cache file
 * can round-trip through `var_export()` without dragging in webonyx
 * `Type` instances (closures, lazy state). The applier rehydrates the
 * actual {@see Type} from this enum at runtime.
 */
enum ScalarKind: string
{
    case Id = 'id';
    case Boolean = 'boolean';
    case Int = 'int';
    case Float = 'float';
    case String = 'string';
    case DateTime = 'datetime';
    case Json = 'json';
    /**
     * Backed-enum scalar. The concrete GraphQL EnumType is built lazily
     * by {@see EnumTypeRegistry} from the
     * PHP enum class captured in {@see FieldBlueprint::$enumClass}.
     */
    case Enum = 'enum';
    /**
     * Shopware `PriceField`: a per-currency map of gross/net amounts,
     * emitted as a `[Price!]` list of the shared
     * {@see PriceObjectType}.
     */
    case PriceCollection = 'price_collection';
    /**
     * A list of a {@see GraphQLOutputObject}, typed by the
     * {@see OutputObjectTypeRegistry} from the class captured in
     * {@see FieldBlueprint::$outputObjectClass}. Only for added scalar
     * fields, whose resolver returns the list; never filterable.
     */
    case OutputObjectList = 'output_object_list';
}
