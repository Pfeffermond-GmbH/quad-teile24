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

use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\Exposure\EntityExposureExtension;
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\Schema\EntityTypeBuilder;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Resolves descriptions for one entity type — the type-level
 * description plus per-field descriptions — by merging the owner's and
 * every extension's contributions under the rules locked in by the
 * description design (see `docs/agents/graphql-descriptions.md`):
 *
 *  - **Single source of truth.** Owner + extension both supplying a
 *    description for the same field name → finding (single-owner rule).
 *    Two extensions both supplying it for the same field → finding.
 *  - **Resolver method beats fieldDescriptions().** When a
 *    {@see FieldResolver} sits behind a field and its `resolve()` method
 *    carries a {@see GraphQLDescription} attribute, the attribute wins;
 *    an entry in `fieldDescriptions()` for the same field is a
 *    duplicate-source error.
 *  - **Associations are silent.** A `fieldDescriptions()` entry whose
 *    key matches an association field on the entity is rejected.
 *  - **Stale-key check.** Every key in any contributor's
 *    `fieldDescriptions()` must map to an emitted scalar / added-scalar
 *    / resolver field on the type, or on the type in another
 *    deployment, or it is rejected as a renamed / removed field that
 *    left a drifting doc behind.
 *  - **Missing-description check.** Every emitted scalar / added-scalar
 *    / resolver field must end up with a resolved description (string
 *    or explicit `null`) from one source, or it is rejected.
 *  - **Owner type description.** Only the owner writes the type
 *    description. One that is empty or whitespace-only is a finding —
 *    `null` is the opt-out.
 *
 * Returns a {@see EntityDescription} the caller passes to
 * {@see EntityTypeBuilder} as the
 * type-level description plus the per-public-name description map.
 *
 * Framework-generated fields excluded from the strict check: the
 * synthesised `id` field and any association field. These carry
 * framework-canned descriptions (or none, in the case of associations)
 * and are not authorable.
 */
#[Exclude]
final class EntityDescriptionResolution
{
    /**
     * @param array<string, FieldResolver> $effectiveFieldOverrides Map of
     *        the resolver override that EntityTypeBuilder will install
     *        for each emitted field, keyed by the same key
     *        EntityTypeBuilder uses for lookup (the field's
     *        `dalPropertyName`, which is identical to the GraphQL name
     *        for added-scalar / inlined fields).
     * @param list<EntityExposureExtension> $extensions
     */
    public static function resolve(
        EntityBlueprint $entity,
        ?EntityExposure $exposure,
        array $extensions,
        array $effectiveFieldOverrides,
        SchemaDocumentationFindingsAggregator $findings,
    ): EntityDescription {
        $typeDescription = self::resolveTypeDescription($entity, $exposure, $findings);
        $fieldDescriptions = self::resolveFieldDescriptions(
            entity: $entity,
            exposure: $exposure,
            extensions: $extensions,
            effectiveFieldOverrides: $effectiveFieldOverrides,
            findings: $findings,
        );

        return new EntityDescription($typeDescription, $fieldDescriptions);
    }

    // Only the owner exposure carries a type-level description; extensions cannot contribute one.
    private static function resolveTypeDescription(
        EntityBlueprint $entity,
        ?EntityExposure $exposure,
        SchemaDocumentationFindingsAggregator $findings,
    ): ?string {
        $description = $exposure?->description();
        if ($description === null || trim($description) !== '') {
            return $description;
        }
        $findings->add(sprintf(
            'Type "%s": description is empty / whitespace. Either write a real description in %s::description() or '
            . 'return null to explicitly opt out.',
            $entity->typeName,
            $exposure::class,
        ));

        return null;
    }

    /**
     * @param list<EntityExposureExtension> $extensions
     * @param array<string, FieldResolver> $effectiveFieldOverrides
     * @return array<string, ?string>
     */
    private static function resolveFieldDescriptions(
        EntityBlueprint $entity,
        ?EntityExposure $exposure,
        array $extensions,
        array $effectiveFieldOverrides,
        SchemaDocumentationFindingsAggregator $findings,
    ): array {
        $typeName = $entity->typeName;

        $emittedScalarKeys = [];
        $emittedScalarKeysOrdered = [];
        foreach ($entity->scalarFields as $field) {
            $emittedScalarKeys[$field->graphqlName] = $field->dalPropertyName;
            $emittedScalarKeysOrdered[] = $field->graphqlName;
        }

        // An emitted scalar that shadows a DAL association of the same name (e.g. `state`) is documented as a scalar.
        $associationKeys = [];
        foreach ($entity->associationFields as $association) {
            if (isset($emittedScalarKeys[$association->graphqlName])) {
                continue;
            }
            $associationKeys[$association->graphqlName] = true;
        }

        $resolverAttributeByDal = [];
        foreach ($effectiveFieldOverrides as $dalPropertyName => $resolver) {
            $resolverAttributeByDal[$dalPropertyName] = self::readResolverAttribute($resolver, $typeName, $findings);
        }

        $contributors = [];
        if ($exposure !== null) {
            $contributors[] = [
                'source' => 'owner ' . $exposure::class,
                'entries' => $exposure->fieldDescriptions(),
            ];
        }
        foreach ($extensions as $extension) {
            $contributors[] = [
                'source' => 'extension ' . $extension::class,
                'entries' => $extension->fieldDescriptions(),
            ];
        }

        $merged = [];
        $mergedSource = [];
        foreach ($contributors as $contributor) {
            foreach ($contributor['entries'] as $publicName => $description) {
                if (array_key_exists($publicName, $merged)) {
                    $findings->add(sprintf(
                        'Type "%s", field "%s": described by both %s and %s. Only one contributor may document a given field.',
                        $typeName,
                        $publicName,
                        $mergedSource[$publicName],
                        $contributor['source'],
                    ));

                    continue;
                }
                $merged[$publicName] = $description;
                $mergedSource[$publicName] = $contributor['source'];
            }
        }

        // A field this deployment hides is still emitted by the other one, so its description is not stale.
        $hiddenFieldKeys = array_flip(array_merge([], ...array_values($entity->hiddenFieldsByDeployment)));
        foreach ($merged as $publicName => $_) {
            if (isset($associationKeys[$publicName])) {
                $findings->add(sprintf(
                    'Type "%s", field "%s": associations are not documentable; remove this entry from %s\'s fieldDescriptions().',
                    $typeName,
                    $publicName,
                    $mergedSource[$publicName],
                ));

                continue;
            }
            if (!array_key_exists($publicName, $emittedScalarKeys) && !isset($hiddenFieldKeys[$publicName])) {
                $findings->add(sprintf(
                    'Type "%s", field "%s": no such field is emitted on this type. Stale fieldDescriptions() entry in %s; remove it (likely a rename or removal).',
                    $typeName,
                    $publicName,
                    $mergedSource[$publicName],
                ));
            }
        }

        $resolved = [];
        foreach ($emittedScalarKeysOrdered as $publicName) {
            $dalProperty = $emittedScalarKeys[$publicName];
            $attribute = $resolverAttributeByDal[$dalProperty] ?? null;
            $hasEntry = array_key_exists($publicName, $merged);
            $hasAttribute = $attribute !== null
                && ($attribute->kind === DescriptionAttributeKind::Attribute
                    || $attribute->kind === DescriptionAttributeKind::Duplicate);

            if ($hasAttribute && $hasEntry) {
                $findings->add(sprintf(
                    'Type "%s", field "%s": described both by a #[GraphQLDescription] attribute on its resolver and by %s. Use only one source.',
                    $typeName,
                    $publicName,
                    $mergedSource[$publicName],
                ));
            }

            if ($attribute !== null && $attribute->kind === DescriptionAttributeKind::Attribute) {
                $resolved[$publicName] = $attribute->description;

                continue;
            }
            if ($hasEntry) {
                // Skip association keys (already reported).
                if (isset($associationKeys[$publicName])) {
                    $resolved[$publicName] = null;

                    continue;
                }
                $resolved[$publicName] = $merged[$publicName];

                continue;
            }

            $findings->add(sprintf(
                'Type "%s", field "%s": missing description. Add an entry to %s::fieldDescriptions() (or null for the explicit opt-out), or attach #[GraphQLDescription] to the resolver method if one is wired.',
                $typeName,
                $publicName,
                $exposure !== null ? $exposure::class : 'the target exposure',
            ));
            $resolved[$publicName] = null;
        }

        return $resolved;
    }

    private static function readResolverAttribute(
        FieldResolver $resolver,
        string $typeName,
        SchemaDocumentationFindingsAggregator $findings,
    ): ?DescriptionAttribute {
        $reflection = new ReflectionClass($resolver);
        if (!$reflection->hasMethod('resolve')) {
            return null;
        }
        $method = $reflection->getMethod('resolve');
        $read = DescriptionResolver::read($method);
        if ($read->kind === DescriptionAttributeKind::Duplicate) {
            $findings->add(sprintf(
                'Type "%s": resolver %s::resolve() has more than one #[GraphQLDescription] attribute; pick exactly one.',
                $typeName,
                $resolver::class,
            ));
        }

        return $read;
    }
}
