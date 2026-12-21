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

use GraphQL\Type\Definition\Type;
use LogicException;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Cache\FieldBlueprint;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Cache\SchemaBlueprintCompiler;
use Pickware\GraphqlBundle\Exposure\AddedConnectionFieldResolver;
use Pickware\GraphqlBundle\Exposure\AddedToOneAssociationFieldResolver;
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagDirective;
use Pickware\GraphqlBundle\Query\OutputObjectTypeRegistry;
use Pickware\GraphqlBundle\Schema\Documentation\EntityDescription;
use Pickware\GraphqlBundle\Schema\Documentation\EntityDescriptionResolution;
use Pickware\GraphqlBundle\Schema\Resolver\AddedConnectionFieldInvoker;
use Pickware\GraphqlBundle\Schema\Resolver\AddedToOneAssociationFieldInvoker;
use Pickware\GraphqlBundle\Schema\Resolver\AdditiveCostCalculator;
use Pickware\GraphqlBundle\Schema\Resolver\FieldOverrideInvoker;
use Pickware\GraphqlBundle\Schema\Resolver\FkGlobalIdResolver;
use Pickware\GraphqlBundle\Schema\Resolver\GlobalIdResolver;
use Pickware\GraphqlBundle\Schema\Resolver\PriceCollectionFieldResolver;
use Pickware\GraphqlBundle\Schema\Resolver\ScalarFieldResolver;
use ReflectionClass;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/**
 * Pure-logic builder that turns an {@see EntityBlueprint} into a frozen
 * {@see MutableObjectType}. The builder no longer touches the DAL: every
 * field-classification decision (scalar kind, nullability, hidden flag)
 * was already made by {@see SchemaBlueprintCompiler} so a cold-cache
 * rebuild and a cached load take the exact same code path here.
 *
 * there is no field-level ACL. Authorization is enforced
 * at the entity-level on root list/single fields (and via access-scope
 * directives) — never on individual scalar fields.
 *
 * Responsibilities:
 *
 * 1. attach the singleton `Node` interface and override the `id` field
 *    with a Relay {@see GlobalId} so the type is refetchable via
 *    `node(id: ID!)`,
 * 2. expand each {@see FieldBlueprint} into a webonyx field config that
 *    reads the value via {@see Entity::get()},
 * 3. delegate associations to {@see AssociationFieldMapper} which reuses
 *    {@see NodeInterfaceProvider} to bind the right target type,
 * 4. call `MutableObjectType::freeze()` before returning so consumers
 *    can reuse the type without tripping GraphQLite's
 *    "must freeze before fetching its fields" assertion.
 */
final class EntityTypeBuilder
{
    public function __construct(
        private readonly ScalarTypeTranslator $scalarTypeTranslator,
        private readonly NodeInterfaceProvider $nodeInterfaceProvider,
        private readonly AssociationFieldMapper $associationFieldMapper,
        private readonly EnumTypeRegistry $enumTypeRegistry,
        private readonly OutputObjectTypeRegistry $outputObjectTypeRegistry,
    ) {}

    /**
     * @param array<string, FieldResolver> $fieldOverrides Map of DAL property name to override resolver.
     * @param EntityDescription|null $description Pre-resolved type + per-field descriptions.
     *        Passed as `null` only from unit-test scaffolding that does
     *        not exercise documentation; production code always supplies
     *        a value computed by
     *        {@see EntityDescriptionResolution::resolve()}.
     * @param array<string, AddedConnectionFieldResolver> $addedConnectionResolvers Runtime resolvers
     *        for the entity's added connection fields, keyed by GraphQL field name. The matching
     *        schema-shape specs live on {@see EntityBlueprint::$addedConnectionFields}.
     * @param array<string, AddedToOneAssociationFieldResolver> $addedToOneAssociationResolvers Same, for {@see EntityBlueprint::$addedToOneAssociationFields}.
     */
    public function buildFromBlueprint(
        EntityBlueprint $entity,
        array $fieldOverrides = [],
        ?EntityDescription $description = null,
        array $addedConnectionResolvers = [],
        array $addedToOneAssociationResolvers = [],
    ): MutableObjectType {
        $typeName = $entity->typeName;
        $scalarFields = $entity->scalarFields;
        $associationFields = $entity->associationFields;
        $addedConnectionFields = $entity->addedConnectionFields;
        $addedToOneAssociationFields = $entity->addedToOneAssociationFields;
        $nodeInterface = $this->nodeInterfaceProvider->interface();
        $scalarTypeTranslator = $this->scalarTypeTranslator;
        $enumTypeRegistry = $this->enumTypeRegistry;
        $outputObjectTypeRegistry = $this->outputObjectTypeRegistry;
        $associationMapper = $this->associationFieldMapper;
        $fieldDescriptions = $description !== null ? $description->fieldDescriptions : [];

        $typeConfig = [
            'name' => $typeName,
            'interfaces' => [$nodeInterface],
            'fields' => static function() use (
                $typeName,
                $scalarFields,
                $associationFields,
                $addedConnectionFields,
                $addedConnectionResolvers,
                $addedToOneAssociationFields,
                $addedToOneAssociationResolvers,
                $associationMapper,
                $scalarTypeTranslator,
                $enumTypeRegistry,
                $outputObjectTypeRegistry,
                $fieldOverrides,
                $fieldDescriptions,
            ): array {
                $definitions = [];
                foreach ($scalarFields as $field) {
                    if ($field->kind === ScalarKind::Enum) {
                        if ($field->enumClass === null) {
                            throw new LogicException(sprintf(
                                'FieldBlueprint "%s" on type "%s" has kind=Enum but no enumClass — this is a compiler bug.',
                                $field->graphqlName,
                                $typeName,
                            ));
                        }
                        $type = $enumTypeRegistry->for($field->enumClass);
                    } elseif ($field->kind === ScalarKind::OutputObjectList && $field->outputObjectClass !== null) {
                        $type = Type::listOf(Type::nonNull($outputObjectTypeRegistry->get($field->outputObjectClass)));
                    } else {
                        $type = $scalarTypeTranslator->byScalarKind($field->kind);
                    }
                    $resolved = $field->nonNull ? Type::nonNull($type) : $type;
                    $propertyName = $field->dalPropertyName;
                    $override = $fieldOverrides[$propertyName] ?? null;

                    if ($override !== null) {
                        // Field override replaces the default
                        // entity getter with the resolver returned by the
                        // exposure.
                        $resolveFn = new FieldOverrideInvoker($override);
                    } elseif ($field->kind === ScalarKind::PriceCollection) {
                        // Must precede the FK branch: a price field also carries a target type name, for the currency of each entry.
                        $resolveFn = new PriceCollectionFieldResolver($propertyName, $field->fkTargetTypeName);
                    } elseif ($field->fkTargetTypeName !== null) {
                        // Foreign-key field whose referenced entity is
                        // exposed: encode the raw UUID as a Relay
                        // {@see GlobalId} under the target type so callers
                        // can pass it straight back into `node(id:)`.
                        $resolveFn = new FkGlobalIdResolver($propertyName, $field->fkTargetTypeName);
                    } else {
                        $resolveFn = new ScalarFieldResolver($propertyName);
                    }

                    $definition = [
                        'type' => $resolved,
                        'resolve' => $resolveFn,
                    ];
                    if ($field->deprecationReason !== null) {
                        $definition['deprecationReason'] = $field->deprecationReason;
                    }
                    if (array_key_exists($field->graphqlName, $fieldDescriptions)) {
                        $resolvedDescription = $fieldDescriptions[$field->graphqlName];
                        if ($resolvedDescription !== null) {
                            $definition['description'] = $resolvedDescription;
                        }
                    }
                    if ($override !== null) {
                        // per-resolver cost override. We standardize on
                        // GraphQLite's `#[Cost(complexity: N)]` (the same
                        // attribute MutationFieldFactory reads on mutation
                        // methods) so the bundle has exactly one cost
                        // annotation. Authors place it on the resolver's
                        // `resolve()` method — webonyx's QueryComplexity rule
                        // then asks the field for this callback and charges
                        // the configured weight on top of the children's
                        // complexity. Without an attribute the per-field cost
                        // stays at the default 1.
                        $complexity = self::costFromResolveMethod($override);
                        if ($complexity !== null) {
                            $definition['complexity'] = new AdditiveCostCalculator($complexity);
                        }
                    }
                    $definitions[$field->graphqlName] = $definition;
                }

                $relationDefinitions = [];
                foreach ($associationFields as $association) {
                    $field = $associationMapper->fromBlueprint($association);
                    if ($field === null) {
                        continue;
                    }
                    $relationDefinitions[$field['name']] = $field['definition'];
                }

                foreach ($addedToOneAssociationFields as $toOneSpec) {
                    $resolver = $addedToOneAssociationResolvers[$toOneSpec->getGraphqlName()] ?? null;
                    if ($resolver === null) {
                        continue;
                    }
                    $definition = $associationMapper->addedToOneAssociationFieldDefinition(
                        $toOneSpec->getTargetEntityName(),
                        new AddedToOneAssociationFieldInvoker($resolver),
                    );
                    if ($definition === null) {
                        continue;
                    }
                    $relationDefinitions[$toOneSpec->getGraphqlName()] = $definition;
                }

                foreach ($addedConnectionFields as $connectionSpec) {
                    $resolver = $addedConnectionResolvers[$connectionSpec->graphqlName] ?? null;
                    if ($resolver === null) {
                        continue;
                    }
                    $definition = $associationMapper->addedConnectionFieldDefinition(
                        $connectionSpec->targetEntityName,
                        new AddedConnectionFieldInvoker($resolver),
                    );
                    // Target entity not exposed → its type is unknown; skip the field (mirrors associations).
                    if ($definition === null) {
                        continue;
                    }
                    $relationDefinitions[$connectionSpec->graphqlName] = $definition;
                }

                // A relation can be a DAL association on one Shopware version and an added field on another.
                ksort($relationDefinitions, SORT_STRING);
                $definitions = array_merge($definitions, $relationDefinitions);

                $definitions['id'] = [
                    'type' => Type::nonNull(Type::id()),
                    'description' => 'Global identifier for this entity.',
                    'resolve' => new GlobalIdResolver($typeName),
                ];

                return $definitions;
            },
        ];

        if ($description !== null && $description->typeDescription !== null) {
            $typeConfig['description'] = $description->typeDescription;
        }
        if ($entity->featureFlag !== null) {
            $typeConfig[FeatureFlagDirective::CONFIG_KEY] = $entity->featureFlag;
        }

        $type = new MutableObjectType($typeConfig);
        $type->freeze();

        return $type;
    }

    /**
     * Reads {@see Cost} from a resolver's `resolve()` method via reflection.
     * Returns the declared `complexity`, or `null` when the attribute is
     * absent or the complexity is non-positive (no point installing a
     * callback that just returns `0 + children`).
     */
    public static function costFromResolveMethod(object $resolver): ?int
    {
        $reflection = new ReflectionClass($resolver);
        if (!$reflection->hasMethod('resolve')) {
            return null;
        }
        $attributes = $reflection->getMethod('resolve')->getAttributes(Cost::class);
        if ($attributes === []) {
            return null;
        }
        $cost = $attributes[0]->newInstance();

        return $cost->complexity > 0 ? $cost->complexity : null;
    }
}
