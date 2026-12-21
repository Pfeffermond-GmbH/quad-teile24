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

use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\FragmentDefinitionNode;
use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\InlineFragmentNode;
use GraphQL\Language\AST\SelectionNode;
use GraphQL\Language\AST\SelectionSetNode;
use GraphQL\Type\Definition\ResolveInfo;
use Pickware\GraphqlBundle\Cache\EntityBlueprintRegistry;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ParentAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Throwable;

/**
 * Walks the GraphQL selection AST attached to a {@see ResolveInfo} and
 * applies matching `Criteria::addAssociation()` calls to the supplied
 * {@see Criteria}.
 *
 * The walker considers only fields that map to {@see AssociationField}
 * properties on the parent {@see EntityDefinition}; scalar fields and
 * {@see TranslatedField}s do not need explicit association loading
 * because DAL hydrates them eagerly with the parent search.
 *
 * Connection wrappers (`edges { node { ... } }`) are flattened: when the
 * selection navigates `<assoc>.edges.node.<inner>`, the walker treats the
 * inner selection as if it were a direct child of the assoc field, so
 * `Criteria::addAssociation('lineItems.product')` is emitted instead of
 * the literal `lineItems.edges.node.product`.
 *
 * Defaults from {@see EntityExposure::eagerLoadAssociations()}
 * are merged in by callers — this class only translates the request shape.
 */
// Not declared `final` so resolver unit tests can mock the selection-aware
// criteria step without needing a fully-constructed webonyx ResolveInfo.
class ResolveInfoToCriteria
{
    public function __construct(
        private readonly EntityBlueprintRegistry $blueprintRegistry,
    ) {}

    /**
     * @param EntityDefinition<Entity> $rootDefinition
     */
    public function applyTo(Criteria $criteria, ResolveInfo $resolveInfo, EntityDefinition $rootDefinition): void
    {
        // `$resolveInfo->fieldNodes` contains the field node(s) for the
        // current resolver position (e.g. `products`). Their `selectionSet`
        // holds the actual selections we want to introspect — drill in
        // before doing anything else.
        $innerSelections = [];
        foreach ($resolveInfo->fieldNodes as $fieldNode) {
            if ($fieldNode->selectionSet === null) {
                continue;
            }
            $innerSelections = array_merge(
                $innerSelections,
                $this->mergeFieldSelections($fieldNode->selectionSet->selections, $resolveInfo->fragments),
            );
        }

        $rootSelections = $this->unwrapConnectionSelections($innerSelections, $resolveInfo);

        foreach ($this->collectAssociationPaths($rootSelections, $rootDefinition, $resolveInfo) as $path) {
            $criteria->addAssociation($path);
        }
    }

    /**
     * @param iterable<SelectionNode> $selections
     * @param array<string, FragmentDefinitionNode> $fragments
     * @return list<FieldNode>
     */
    private function mergeFieldSelections(iterable $selections, array $fragments): array
    {
        $fields = [];
        foreach ($selections as $selection) {
            if ($selection instanceof FieldNode) {
                $fields[] = $selection;

                continue;
            }
            if ($selection instanceof InlineFragmentNode) {
                $fields = array_merge($fields, $this->extractFieldNodes($selection->selectionSet, $fragments));

                continue;
            }
            if ($selection instanceof FragmentSpreadNode) {
                $fragment = $fragments[$selection->name->value] ?? null;
                if ($fragment !== null) {
                    $fields = array_merge($fields, $this->extractFieldNodes($fragment->selectionSet, $fragments));
                }
            }
        }

        return $fields;
    }

    /**
     * @param array<string, FragmentDefinitionNode> $fragments
     * @return list<FieldNode>
     */
    private function extractFieldNodes(SelectionSetNode $selectionSet, array $fragments): array
    {
        return $this->mergeFieldSelections($selectionSet->selections, $fragments);
    }

    /**
     * Drill through the standard Relay Connection wrapper so the caller sees
     * the inner node selection set directly. Returns the input unchanged when
     * no `edges { node { ... } }` shape is present.
     *
     * @param list<FieldNode> $selections
     * @return list<FieldNode>
     */
    private function unwrapConnectionSelections(array $selections, ResolveInfo $resolveInfo): array
    {
        $expanded = [];
        foreach ($selections as $field) {
            if ($field->name->value === 'edges' && $field->selectionSet !== null) {
                foreach ($this->mergeFieldSelections($field->selectionSet->selections, $resolveInfo->fragments) as $edgeChild) {
                    if ($edgeChild->name->value === 'node' && $edgeChild->selectionSet !== null) {
                        $expanded = array_merge(
                            $expanded,
                            $this->mergeFieldSelections($edgeChild->selectionSet->selections, $resolveInfo->fragments),
                        );
                    }
                }

                continue;
            }
            $expanded[] = $field;
        }

        return $expanded;
    }

    /**
     * @param list<FieldNode> $selections
     * @param EntityDefinition<Entity> $definition
     * @return list<string>
     */
    private function collectAssociationPaths(array $selections, EntityDefinition $definition, ResolveInfo $resolveInfo): array
    {
        $paths = [];
        foreach ($selections as $field) {
            $fieldName = $field->name->value;
            $dalField = $this->resolveDalField($definition, $fieldName);
            if (!$dalField instanceof AssociationField) {
                continue;
            }
            if ($field->selectionSet === null) {
                continue;
            }
            // Shopware-core throws `ParentAssociationCanNotBeFetched` when
            // `parent` is added to a Criteria, so we never emit the path
            // here. The runtime resolves `parent` through the dedicated
            // {@see \Pickware\GraphqlBundle\Schema\Resolver\ParentAssociationResolver}
            // which re-fetches by `parentId` and threads this same walker
            // through the nested query for child selections.
            if ($dalField instanceof ParentAssociationField) {
                continue;
            }

            $childDefinition = $this->resolveTargetDefinition($dalField);
            if ($childDefinition === null) {
                continue;
            }

            $childSelections = $this->unwrapConnectionSelections(
                $this->mergeFieldSelections($field->selectionSet->selections, $resolveInfo->fragments),
                $resolveInfo,
            );

            $childPaths = $this->collectAssociationPaths($childSelections, $childDefinition, $resolveInfo);
            $paths[] = $dalField->getPropertyName();
            foreach ($childPaths as $childPath) {
                $paths[] = $dalField->getPropertyName() . '.' . $childPath;
            }
            // Propagate the target exposure's compile-time eager-load
            // defaults so synthetic scalars and inlined associations work
            // when their owning entity is reached through a parent.
            $childBlueprint = $this->blueprintRegistry->forEntityName($childDefinition->getEntityName());
            if ($childBlueprint !== null) {
                foreach ($childBlueprint->eagerLoadAssociations as $eagerLoadPath) {
                    $paths[] = $dalField->getPropertyName() . '.' . $eagerLoadPath;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Translates a GraphQL field name (camel-cased) back to a DAL field. The
     * GraphQL camel-case rule from {@see GraphQLTypeNameResolver::fieldName()}
     * is the identity for already-camel-cased property names, so a direct
     * lookup is sufficient unless {@see EntityExposure::renamedFields()}
     * renamed the association.
     *
     * @param EntityDefinition<Entity> $definition
     */
    private function resolveDalField(EntityDefinition $definition, string $graphQLFieldName): mixed
    {
        $blueprint = $this->blueprintRegistry->forEntityName($definition->getEntityName());
        foreach ($blueprint->associationFields ?? [] as $association) {
            if ($association->graphqlName === $graphQLFieldName) {
                return $definition->getField($association->dalPropertyName);
            }
        }

        return $definition->getField($graphQLFieldName);
    }

    /**
     * @return EntityDefinition<Entity>|null
     */
    private function resolveTargetDefinition(AssociationField $field): ?EntityDefinition
    {
        try {
            if ($field instanceof ManyToManyAssociationField) {
                return $field->getToManyReferenceDefinition();
            }

            return $field->getReferenceDefinition();
        } catch (Throwable) {
            return null;
        }
    }
}
