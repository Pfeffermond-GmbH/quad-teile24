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

use BackedEnum;
use GraphQL\Type\Definition\EnumType;
use LogicException;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Schema\Documentation\EnumDescriptionProvider;
use Pickware\GraphqlBundle\Schema\Documentation\EnumDescriptionResolver;
use Pickware\GraphqlBundle\Schema\Documentation\GraphQLDescription;
use ReflectionClass;
use ReflectionEnum;

/**
 * Builds and memoises one GraphQL {@see EnumType} per PHP backed-enum
 * class encountered while walking the read schema.
 *
 * webonyx rejects schemas that contain two distinct named types with the
 * same name ("Schema must contain unique named types"); the same enum
 * class can therefore be reused by many fields across many entity types,
 * and every call site must receive the exact same {@see EnumType}
 * instance. This registry owns the singleton-per-class guarantee.
 *
 * The GraphQL type name is derived from the PHP class's short name
 * (e.g. `Pickware\Erp\Warehouse\Model\WarehouseStatus` →
 * `WarehouseStatus`), matching the convention authors already use for
 * GraphQL types in the bundle. Enum *values* are the PHP case names
 * (e.g. `WarehouseStatus::Active` → `Active`); the backing scalar value
 * is also kept on the GraphQL enum value so {@see EnumType::serialize()}
 * can round-trip the stored column without a separate lookup.
 *
 * Descriptions are resolved by the {@see EnumDescriptionResolver} DI
 * service — either via a {@see GraphQLDescription} attribute on the
 * class and cases (the canonical pattern for owned enums) or via an
 * {@see EnumDescriptionProvider} hook (for upstream enums and other
 * third-party backed enums we do not own). Any missing, duplicated, or
 * conflicting description is recorded on the shared
 * {@see SchemaDocumentationFindingsAggregator} and surfaced as a single
 * aggregated exception by {@see SchemaBuilder::build()}.
 */
final class EnumTypeRegistry
{
    /** @var array<class-string<BackedEnum>, EnumType> */
    private array $byClass = [];

    /** @var array<string, class-string<BackedEnum>> tracks duplicate short names across enum classes */
    private array $shortNameOwners = [];

    public function __construct(
        private readonly EnumDescriptionResolver $enumDescriptionResolver,
    ) {}

    public function reset(): void
    {
        $this->byClass = [];
        $this->shortNameOwners = [];
    }

    /**
     * @param class-string<BackedEnum> $enumClass
     */
    public function for(string $enumClass): EnumType
    {
        if (isset($this->byClass[$enumClass])) {
            return $this->byClass[$enumClass];
        }

        if (!is_subclass_of($enumClass, BackedEnum::class)) {
            throw new LogicException(sprintf(
                'EnumTypeRegistry::for() requires a BackedEnum class, got "%s". '
                . 'GraphQL exposure requires backed (string- or int-backed) enums; '
                . 'see {@see %s::Enum}.',
                $enumClass,
                ScalarKind::class,
            ));
        }

        $shortName = (new ReflectionClass($enumClass))->getShortName();
        if (isset($this->shortNameOwners[$shortName]) && $this->shortNameOwners[$shortName] !== $enumClass) {
            throw new LogicException(sprintf(
                'GraphQL enum type name collision: "%s" is already registered for "%s" but "%s" tried to claim it again. '
                . 'Two backed enums with the same short class name cannot be exposed under one schema; rename one of them.',
                $shortName,
                $this->shortNameOwners[$shortName],
                $enumClass,
            ));
        }
        $this->shortNameOwners[$shortName] = $enumClass;

        $description = $this->enumDescriptionResolver->resolve($enumClass, $shortName);

        $values = [];
        foreach ((new ReflectionEnum($enumClass))->getCases() as $case) {
            $caseDefinition = [
                'value' => $case->getBackingValue(),
            ];
            $caseDescription = $description->caseDescriptions[$case->getName()] ?? null;
            if ($caseDescription !== null) {
                $caseDefinition['description'] = $caseDescription;
            }
            $values[$case->getName()] = $caseDefinition;
        }

        $config = [
            'name' => $shortName,
            'values' => $values,
        ];
        if ($description->typeDescription !== null) {
            $config['description'] = $description->typeDescription;
        }

        $type = new EnumType($config);

        $this->byClass[$enumClass] = $type;

        return $type;
    }
}
