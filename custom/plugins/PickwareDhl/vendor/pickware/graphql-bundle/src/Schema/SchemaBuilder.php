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

use GraphQL\Type\Definition\Directive;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Schema;
use LogicException;
use Pickware\GraphqlBundle\AccessScope\AccessScopeCapabilityResolver;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessCapability;
use Pickware\GraphqlBundle\AccessScope\RequiresScopesDirective;
use Pickware\GraphqlBundle\AccessScope\ScopeAuthorizationService;
use Pickware\GraphqlBundle\AccessScope\ScopeCombinator;
use Pickware\GraphqlBundle\AccessScope\ScopeGuardedResolver;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Cache\EntityBlueprintRegistry;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Cache\SchemaBlueprint;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Execution\EntityQueryExecutor;
use Pickware\GraphqlBundle\Exposure\ConnectionResolver;
use Pickware\GraphqlBundle\Exposure\EntityExposureExtension;
use Pickware\GraphqlBundle\Exposure\EntityExposureRegistry;
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\Exposure\ReadCriteriaFilterRegistry;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagDirective;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagGates;
use Pickware\GraphqlBundle\Filter\EntityFilterInputTypeFactory;
use Pickware\GraphqlBundle\Filter\FilterInputToCriteriaTranslator;
use Pickware\GraphqlBundle\Mutation\Input\InputObjectTypeRegistry;
use Pickware\GraphqlBundle\Mutation\MutationControllerLocator;
use Pickware\GraphqlBundle\Mutation\MutationFieldFactory;
use Pickware\GraphqlBundle\Pagination\ConnectionPageRequest;
use Pickware\GraphqlBundle\Pagination\KeysetConnectionExecutor;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use Pickware\GraphqlBundle\Query\OutputObjectTypeRegistry;
use Pickware\GraphqlBundle\Query\QueryController;
use Pickware\GraphqlBundle\Query\QueryFieldFactory;
use Pickware\GraphqlBundle\Schema\Documentation\EntityDescriptionResolution;
use Pickware\GraphqlBundle\Schema\Documentation\SchemaDocumentationFindingsAggregator;
use Pickware\GraphqlBundle\Schema\Resolver\InlinedAssociationFieldResolver;
use Pickware\GraphqlBundle\Schema\Resolver\InlinedPriceCollectionFieldResolver;
use Pickware\GraphqlBundle\Schema\Resolver\NodeFetcher;
use Pickware\GraphqlBundle\Schema\Resolver\NodeRootResolver;
use Pickware\GraphqlBundle\Schema\Resolver\RootConnectionResolver;
use Pickware\GraphqlBundle\Schema\Resolver\SingleEntityResolver;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/**
 * Assembles the unified GraphQL {@see Schema} from a precomputed
 * {@see SchemaBlueprint}. Each entity blueprint produces:
 *
 * - one frozen `<EntityName>` ObjectType (via {@see EntityTypeBuilder}),
 * - one `<EntityName>Edge` + `<EntityName>Connection` pair (via
 *   {@see RelayConnectionTypeFactory}),
 * - one root `<entitysPlural>(first: Int, after: String)` Query field
 *   that drives the {@see KeysetConnectionExecutor},
 * - one root `<entity>(id: ID!)` Query field that decodes a Relay
 *   {@see GlobalId} and loads exactly one entity by its DAL primary key.
 *
 * On top of the per-exposure fields, the builder always exposes the
 * unified `node(id: ID!): Node` Relay refetch root that dispatches to
 * the right repository through {@see NodeInterfaceProvider}.
 */
final class SchemaBuilder
{
    public function __construct(
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly EntityTypeBuilder $entityTypeBuilder,
        private readonly RelayConnectionTypeFactory $connectionTypeFactory,
        private readonly NodeInterfaceProvider $nodeInterfaceProvider,
        private readonly ResolveInfoToCriteria $resolveInfoToCriteria,
        private readonly EntityFilterInputTypeFactory $filterInputTypeFactory,
        private readonly FilterInputToCriteriaTranslator $filterTranslator,
        private readonly EntityExposureRegistry $exposureRegistry,
        private readonly EntityClassToTypeRegistry $entityClassToTypeRegistry,
        private readonly MutationFieldFactory $mutationFieldFactory,
        private readonly MutationControllerLocator $mutationControllerLocator,
        private readonly AccessScopeCapabilityResolver $scopeCapabilityResolver,
        private readonly ScopeAuthorizationService $scopeAuthorizationService,
        private readonly EntityQueryExecutor $entityQueryExecutor,
        private readonly KeysetConnectionExecutor $keysetConnectionExecutor,
        private readonly EntityBlueprintRegistry $entityBlueprintRegistry,
        private readonly ReadCriteriaFilterRegistry $readCriteriaFilterRegistry,
        private readonly EnumTypeRegistry $enumTypeRegistry,
        private readonly InputObjectTypeRegistry $inputObjectTypeRegistry,
        private readonly SchemaDocumentationFindingsAggregator $documentationFindings,
        private readonly QueryFieldFactory $queryFieldFactory,
        private readonly OutputObjectTypeRegistry $outputObjectTypeRegistry,
        /** @var iterable<QueryController> */
        #[AutowireIterator(PickwareGraphqlBundle::QUERY_CONTROLLER_TAG)]
        private readonly iterable $queryControllers,
    ) {}

    public function build(
        SchemaBlueprint $blueprint,
        ?GraphQlApiVersion $version = null,
        ?GraphQlDeployment $deployment = null,
        ?FeatureFlagGates $featureFlagGates = null,
    ): Schema {
        // Reset per-build registries; webonyx rejects duplicate named types when re-building (e.g. after cache:clear).
        $this->nodeInterfaceProvider->reset();
        $this->connectionTypeFactory->reset();
        $this->entityClassToTypeRegistry->reset();
        $this->entityBlueprintRegistry->reset();
        $this->filterInputTypeFactory->reset();
        $this->enumTypeRegistry->reset();
        $this->inputObjectTypeRegistry->reset();
        $this->outputObjectTypeRegistry->reset();
        $this->documentationFindings->reset();

        // First pass: build every entity type so association mappers can resolve cross-entity targets via NodeInterfaceProvider.
        $entityTypes = [];
        $readCapabilitiesByTypeName = [];
        foreach ($blueprint->entities as $entity) {
            $exposure = $this->exposureRegistry->exposureFor($entity->definitionClass);
            $ownerOverrides = $exposure?->fieldOverrides() ?? [];
            // addedScalarFields are keyed by GraphQL name (= synthetic dalPropertyName) so they share the fieldOverride namespace.
            if ($exposure !== null) {
                foreach ($exposure->addedScalarFields() as $graphqlName => $field) {
                    $ownerOverrides[$graphqlName] = $field->resolver;
                }
            }
            $fieldOverrides = $this->mergeFieldOverrides($entity->definitionClass, $ownerOverrides);
            // Inlined-association fields follow the addedScalarFields pattern (synthetic FieldBlueprint + override-map resolver).
            foreach ($entity->inlinedAssociationFields as $spec) {
                if ($spec->kind === ScalarKind::PriceCollection) {
                    $fieldOverrides[$spec->graphqlName] = new InlinedPriceCollectionFieldResolver(
                        associationPropertyName: $spec->associationPropertyName,
                        propertyName: $spec->sourcePropertyName,
                        currencyTypeName: $spec->fkTargetTypeName,
                    );

                    continue;
                }
                $fieldOverrides[$spec->graphqlName] = new InlinedAssociationFieldResolver(
                    associationPropertyName: $spec->associationPropertyName,
                    propertyName: $spec->sourcePropertyName,
                    fkTargetTypeName: $spec->fkTargetTypeName,
                );
            }
            $description = EntityDescriptionResolution::resolve(
                entity: $entity,
                exposure: $exposure,
                extensions: $this->exposureRegistry->extensionsFor($entity->definitionClass),
                effectiveFieldOverrides: $fieldOverrides,
                findings: $this->documentationFindings,
            );
            // Added connection fields carry their runtime resolver on the declaring service (owner + extensions),
            // keyed by GraphQL field name. The matching schema-shape specs live on the blueprint.
            $addedConnectionResolvers = [];
            if ($exposure !== null) {
                foreach ($exposure->addedConnectionFields() as $graphqlName => $connectionField) {
                    $addedConnectionResolvers[$graphqlName] = $connectionField->resolver;
                }
            }
            foreach ($this->exposureRegistry->extensionsFor($entity->definitionClass) as $extension) {
                foreach ($extension->addedConnectionFields() as $graphqlName => $connectionField) {
                    $addedConnectionResolvers[$graphqlName] = $connectionField->resolver;
                }
            }
            $addedToOneAssociationResolvers = [];
            foreach ($exposure?->addedToOneAssociationFields() ?? [] as $graphqlName => $toOneField) {
                $addedToOneAssociationResolvers[$graphqlName] = $toOneField->getResolver();
            }
            $type = $this->entityTypeBuilder->buildFromBlueprint(
                $entity,
                $fieldOverrides,
                $description,
                $addedConnectionResolvers,
                $addedToOneAssociationResolvers,
            );
            $entityTypes[$entity->typeName] = $type;
            $readCapabilities = $this->scopeCapabilityResolver->readCapabilities(
                $entity->readAccessScopes,
                sprintf('EntityExposure %s', $entity->exposureClass),
            );
            $readCapabilitiesByTypeName[$entity->typeName] = $readCapabilities;
            $definition = $this->definitionInstanceRegistry->get($entity->definitionClass);
            $this->registerNodeFetcher($entity, $definition, $type, $readCapabilities);
            $this->entityBlueprintRegistry->register($entity, $definition->getEntityClass());
            if ($exposure !== null) {
                $this->readCriteriaFilterRegistry->register($entity->definitionClass, $exposure);
            }
            $this->entityClassToTypeRegistry->register($definition->getEntityClass(), $type);
        }

        $rootFields = [];
        foreach ($blueprint->entities as $entity) {
            $type = $entityTypes[$entity->typeName];
            $exposure = $this->exposureRegistry->exposureFor($entity->definitionClass);
            $customListResolver = $exposure?->listResolver();
            $readCapabilities = $readCapabilitiesByTypeName[$entity->typeName];
            foreach ($this->buildExposureRootFields($entity, $type, $customListResolver, $readCapabilities) as $name => $field) {
                $rootFields[$name] = $field;
            }
        }

        $rootFields['node'] = $this->nodeRootField();
        $this->outputObjectTypeRegistry->reserveNamesOfTypesReachableFrom(new ObjectType([
            'name' => 'Query',
            'fields' => $rootFields,
        ]));

        $queryFields = $this->collectQueryFields($rootFields, $version, $deployment, $featureFlagGates);
        $rootFields = [
            ...$rootFields,
            ...$queryFields,
        ];

        if (count($rootFields) === 1) {
            // No exposures: surface an explicit placeholder so introspection callers can tell this case apart.
            $rootFields['__pickwareGraphQLPlaceholder'] = [
                'type' => Type::string(),
                'description' => 'Placeholder field exposed when no entity exposures are registered.',
                'resolve' => static fn(): string => 'No entity exposures registered.',
            ];
        }

        $mutationFields = $this->collectMutationFields($version, $deployment, $featureFlagGates);
        $directives = [
            ...Directive::getInternalDirectives(),
            RequiresScopesDirective::instance(),
        ];
        // Declared only when used, so the SDL of a schema without gated elements does not change.
        if ($this->containsFeatureFlagGatedElement($blueprint, [...array_values($mutationFields), ...array_values($queryFields)])) {
            $directives[] = FeatureFlagDirective::instance();
        }

        $schemaConfig = [
            'query' => new ObjectType([
                'name' => 'Query',
                'fields' => $rootFields,
            ]),
            'types' => [$this->nodeInterfaceProvider->interface()],
            'directives' => $directives,
        ];

        if ($mutationFields !== []) {
            $schemaConfig['mutation'] = new ObjectType([
                'name' => 'Mutation',
                'description' => 'Custom mutations contributed by EntityExposure::customMutations() controllers.',
                'fields' => $mutationFields,
            ]);
        }

        // Materialise every reachable type so lazy enum descriptions surface in the aggregated documentation findings.
        // Strict enforcement is intentionally not done here: HTTP and introspection must keep serving even when an
        // exposure is under-documented, so subclasses that have not yet caught up with the strict-descriptions cut
        // degrade to missing descriptions instead of crash-looping. The aggregated findings are surfaced by the
        // `pickware-graphql:dump-schema` command, which is the contract gate for the published SDL.
        $schema = new Schema($schemaConfig);
        $schema->getTypeMap();

        return $schema;
    }

    /**
     * @param array<string, array<string, mixed>> $entityRootFields
     * @return array<string, array<string, mixed>>
     */
    private function collectQueryFields(
        array $entityRootFields,
        ?GraphQlApiVersion $version,
        ?GraphQlDeployment $deployment,
        ?FeatureFlagGates $featureFlagGates,
    ): array {
        $fields = [];
        foreach ($this->queryControllers as $controller) {
            foreach ($this->queryFieldFactory->fieldsFor($controller, $version, $deployment, $featureFlagGates) as $name => $definition) {
                if (array_key_exists($name, $fields) || array_key_exists($name, $entityRootFields)) {
                    throw new LogicException(sprintf(
                        'Query controller %s declares the query field "%s", which the Query type already has. '
                        . 'Query field names must be unique across all QueryController services and entity exposures.',
                        $controller::class,
                        $name,
                    ));
                }
                $fields[$name] = $definition;
            }
        }

        ksort($fields);

        return $fields;
    }

    /**
     * The compiler pass already proved that mutation field names are
     * globally unique across every registered controller. The runtime
     * collection step is therefore a flat merge with no
     * validation; if a duplicate ever slips through (e.g. compiler pass
     * skipped during a hot-reload), the last writer simply wins, but
     * that path is unreachable in a normally compiled container.
     *
     * @return array<string, array<string, mixed>>
     */
    private function collectMutationFields(
        ?GraphQlApiVersion $version,
        ?GraphQlDeployment $deployment,
        ?FeatureFlagGates $featureFlagGates,
    ): array {
        $fields = [];
        foreach ($this->exposureRegistry->exposures() as $exposure) {
            foreach ($exposure->customMutations() as $serviceId) {
                $this->appendMutationFields($fields, $serviceId, $version, $deployment, $featureFlagGates);
            }
            // Extensions may contribute mutations onto another bundle's exposure; uniqueness is enforced by the compiler pass.
            foreach ($this->exposureRegistry->extensionsFor($exposure->definition()) as $extension) {
                foreach ($extension->customMutations() as $serviceId) {
                    $this->appendMutationFields($fields, $serviceId, $version, $deployment, $featureFlagGates);
                }
            }
        }

        ksort($fields);

        return $fields;
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     */
    private function appendMutationFields(
        array &$fields,
        string $serviceId,
        ?GraphQlApiVersion $version,
        ?GraphQlDeployment $deployment,
        ?FeatureFlagGates $featureFlagGates,
    ): void {
        $controller = $this->mutationControllerLocator->get($serviceId);
        foreach ($this->mutationFieldFactory->fieldsFor($controller, $version, $deployment, $featureFlagGates) as $name => $definition) {
            $fields[$name] = $definition;
        }
    }

    /**
     * @param list<array<string, mixed>> $customFields
     */
    private function containsFeatureFlagGatedElement(SchemaBlueprint $blueprint, array $customFields): bool
    {
        foreach ($blueprint->entities as $entity) {
            if ($entity->featureFlag !== null) {
                return true;
            }
        }
        foreach ($customFields as $customField) {
            if (isset($customField[FeatureFlagDirective::CONFIG_KEY])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Combines the owner exposure's field overrides with those contributed by
     * every registered {@see EntityExposureExtension}
     * for the same entity. The compiler pass already proved keys do not
     * collide across owner + extensions, so this is a plain union.
     *
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     * @param array<string, FieldResolver> $ownerOverrides
     * @return array<string, FieldResolver>
     */
    private function mergeFieldOverrides(string $definitionClass, array $ownerOverrides): array
    {
        $merged = $ownerOverrides;
        foreach ($this->exposureRegistry->extensionsFor($definitionClass) as $extension) {
            foreach ($extension->fieldOverrides() as $field => $resolver) {
                $merged[$field] = $resolver;
            }
            // Extension-added scalar fields are keyed by GraphQL name (= synthetic dalPropertyName), same as field overrides.
            foreach ($extension->addedScalarFields() as $graphqlName => $field) {
                $merged[$graphqlName] = $field->resolver;
            }
        }

        return $merged;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<GraphQLAccessCapability> $readCapabilities
     */
    private function registerNodeFetcher(
        EntityBlueprint $entity,
        EntityDefinition $definition,
        MutableObjectType $type,
        array $readCapabilities,
    ): void {
        $fetchById = new NodeFetcher(
            entityQueryExecutor: $this->entityQueryExecutor,
            scopeAuthorizationService: $this->scopeAuthorizationService,
            entity: $entity,
            definition: $definition,
            readCapabilities: $readCapabilities,
        );

        $this->nodeInterfaceProvider->register($entity->typeName, $entity->entityName, $type, $fetchById);
    }

    /**
     * @param list<GraphQLAccessCapability> $readCapabilities
     * @return array<string, array<string, mixed>>
     */
    private function buildExposureRootFields(
        EntityBlueprint $entity,
        MutableObjectType $nodeType,
        ?ConnectionResolver $customListResolver = null,
        array $readCapabilities = [],
    ): array {
        $definition = $this->definitionInstanceRegistry->get($entity->definitionClass);
        $typeName = $entity->typeName;
        $connectionType = $this->connectionTypeFactory->connectionFor($nodeType);
        $eagerLoadDefaults = $entity->eagerLoadAssociations;

        $singularFieldName = lcfirst($typeName);
        $listFieldName = $entity->listFieldName !== '' ? $entity->listFieldName : ($singularFieldName . 's');

        $args = [
            'first' => [
                'type' => Type::int(),
                'defaultValue' => ConnectionPageRequest::DEFAULT_PAGE_SIZE,
            ],
            'after' => ['type' => Type::string()],
        ];

        $filterInputType = $this->filterInputTypeFactory->build($entity);
        if ($filterInputType !== null) {
            $args['filter'] = ['type' => $filterInputType];
        }

        // `#[Cost(complexity: N)]` on a custom resolver's resolve() method becomes the per-row weight; default is 1.
        $perRowCost = $customListResolver !== null ? (EntityTypeBuilder::costFromResolveMethod($customListResolver) ?? 1) : 1;

        $listResolveFn = new RootConnectionResolver(
            keysetConnectionExecutor: $this->keysetConnectionExecutor,
            resolveInfoToCriteria: $this->resolveInfoToCriteria,
            filterTranslator: $this->filterTranslator,
            entity: $entity,
            definition: $definition,
            eagerLoadDefaults: $eagerLoadDefaults,
            customListResolver: $customListResolver,
        );

        if ($readCapabilities !== []) {
            $listResolveFn = ScopeGuardedResolver::anyOf(
                $this->scopeAuthorizationService,
                $readCapabilities,
                $listResolveFn,
            );
        }

        $listField = [
            'type' => Type::nonNull($connectionType),
            'args' => $args,
            // Connection cost = (childrenComplexity + perRowCost) * first; the bundle does not enforce a maximum itself.
            'complexity' => static function(int $childrenComplexity, array $args) use ($perRowCost): int {
                $first = isset($args['first']) ? max(1, (int) $args['first']) : ConnectionPageRequest::DEFAULT_PAGE_SIZE;

                return FieldComplexity::multiply(FieldComplexity::add($childrenComplexity, $perRowCost), $first);
            },
            'resolve' => $listResolveFn,
        ];
        if ($readCapabilities !== []) {
            $listField['requiresScopes'] = self::sideChannelFor($readCapabilities, mode: ScopeCombinator::AnyOf);
        }

        $singleField = $this->singleEntityField(
            $nodeType,
            $typeName,
            $entity,
            $definition,
            $readCapabilities,
        );
        if ($entity->featureFlag !== null) {
            $listField[FeatureFlagDirective::CONFIG_KEY] = $entity->featureFlag;
            $singleField[FeatureFlagDirective::CONFIG_KEY] = $entity->featureFlag;
        }

        return [
            $listFieldName => $listField,
            $singularFieldName => $singleField,
        ];
    }

    /**
     * @param list<GraphQLAccessCapability> $capabilities
     * @return array{anyOf: list<string>, allOf: list<string>}
     */
    private static function sideChannelFor(array $capabilities, ScopeCombinator $mode): array
    {
        $strings = array_map(static fn(GraphQLAccessCapability $capability): string => $capability->toString(), $capabilities);

        return [
            'anyOf' => $mode === ScopeCombinator::AnyOf ? $strings : [],
            'allOf' => $mode === ScopeCombinator::AllOf ? $strings : [],
        ];
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<GraphQLAccessCapability> $readCapabilities
     * @return array<string, mixed>
     */
    private function singleEntityField(
        MutableObjectType $nodeType,
        string $typeName,
        EntityBlueprint $entity,
        EntityDefinition $definition,
        array $readCapabilities = [],
    ): array {
        $resolveFn = new SingleEntityResolver(
            entityQueryExecutor: $this->entityQueryExecutor,
            entity: $entity,
            definition: $definition,
        );

        if ($readCapabilities !== []) {
            $resolveFn = ScopeGuardedResolver::anyOf(
                $this->scopeAuthorizationService,
                $readCapabilities,
                $resolveFn,
            );
        }

        $field = [
            'type' => $nodeType,
            'description' => sprintf('Loads a single %s by id.', $typeName),
            'args' => [
                'id' => ['type' => Type::nonNull(Type::id())],
            ],
            'resolve' => $resolveFn,
        ];
        if ($readCapabilities !== []) {
            $field['requiresScopes'] = self::sideChannelFor($readCapabilities, mode: ScopeCombinator::AnyOf);
        }

        return $field;
    }

    /**
     * @return array<string, mixed>
     */
    private function nodeRootField(): array
    {
        return [
            'type' => $this->nodeInterfaceProvider->interface(),
            'description' => 'Loads any entity by its global id. Requires the read scopes of the type the id belongs to.',
            'args' => [
                'id' => ['type' => Type::nonNull(Type::id())],
            ],
            'resolve' => new NodeRootResolver($this->nodeInterfaceProvider),
        ];
    }
}
