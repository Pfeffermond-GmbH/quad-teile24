<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use DateTimeInterface;
use GraphQL\Type\Definition\Type;
use LogicException;
use Pickware\GraphqlBundle\Cache\ScalarKind;

/**
 * Single point that knows how to map every scalar shape the bundle
 * understands to its webonyx {@see Type}. Two domains feed in:
 *
 * - DAL fields are classified into a {@see ScalarKind} enum at compile
 *   time and translated for the read schema by
 *   {@see EntityTypeBuilder}.
 * - Mutation arguments and DTO promoted constructor parameters are
 *   classified by reflecting their PHP type name and translated for the
 *   write schema by {@see Mutation\MutationFieldFactory} and
 *   {@see Mutation\Input\InputObjectTypeRegistry}.
 *
 * Both call sites need the same custom types (`DateTime`, `Json`,
 * `Price`) to resolve to the same shared instance, so the lookup lives
 * behind one service rather than two parallel ones.
 */
final class ScalarTypeTranslator
{
    public function __construct(
        private readonly DateTimeScalarType $dateTimeType,
        private readonly JsonScalarType $jsonType,
        private readonly PriceObjectType $priceType,
    ) {}

    public function byScalarKind(ScalarKind $kind): Type
    {
        return match ($kind) {
            ScalarKind::Id => Type::id(),
            ScalarKind::Boolean => Type::boolean(),
            ScalarKind::Int => Type::int(),
            ScalarKind::Float => Type::float(),
            ScalarKind::String => Type::string(),
            ScalarKind::DateTime => $this->dateTimeType,
            ScalarKind::Json => $this->jsonType,
            // A `PriceField` always holds a whole per-currency map, so
            // the field type is the list; the caller still wraps it in
            // `nonNull` when the DAL column is required.
            ScalarKind::PriceCollection => Type::listOf(Type::nonNull($this->priceType)),
            // Backed-enum fields are typed by the dedicated
            // {@see EnumTypeRegistry}, which needs the concrete PHP enum
            // class from the FieldBlueprint; the global translator does
            // not carry enough context to mint the right EnumType.
            ScalarKind::Enum => throw new LogicException(
                'ScalarTypeTranslator cannot translate ScalarKind::Enum directly — use EnumTypeRegistry::for() with the FieldBlueprint\'s enumClass instead.',
            ),
            ScalarKind::OutputObjectList => throw new LogicException(
                'ScalarTypeTranslator cannot translate ScalarKind::OutputObjectList directly — use OutputObjectTypeRegistry::get() with the FieldBlueprint\'s outputObjectClass instead.',
            ),
        };
    }

    public function byPhpType(string $phpType): ?Type
    {
        return match ($phpType) {
            'string' => Type::string(),
            'int' => Type::int(),
            'float' => Type::float(),
            'bool' => Type::boolean(),
            DateTimeInterface::class, 'DateTime', 'DateTimeImmutable' => $this->dateTimeType,
            default => null,
        };
    }
}
