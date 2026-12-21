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

use BackedEnum;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use ReflectionEnum;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Resolves the description of one backed enum class — its type-level
 * description plus per-case descriptions — by combining the two
 * documentation sources (attributes on the class/cases, and tagged
 * {@see EnumDescriptionProvider} services) under the conflict, opt-out,
 * and completeness rules locked in by the description design (see
 * `docs/agents/graphql-descriptions.md`).
 *
 * Returns a {@see EnumDescription} containing the resolved value for
 * each slot, or `null` for the explicit opt-out. Every rule violation
 * is recorded as a finding on the shared
 * {@see SchemaDocumentationFindingsAggregator} so a single schema-build
 * pass surfaces every offender at once.
 *
 * Resolution rules (applied uniformly to type-level and per-case slots):
 *
 *  - Exactly one source supplies a non-null result → that wins.
 *  - Both an attribute AND a provider hit → finding (single-source-of-
 *    truth rule). The attribute value is preferred for the materialised
 *    schema only so the build still produces an `EnumDescription`; the
 *    error is surfaced via the aggregated exception.
 *  - Two or more providers each return non-null for the same enum class
 *    → finding (cross-provider collision). The first non-null wins for
 *    materialisation purposes only.
 *  - No source supplies anything → finding (missing description). The
 *    materialised description falls back to `null` (= explicit opt-out)
 *    so the schema is still buildable for the rest of the walk.
 *
 * Completeness rule (per-case only):
 *
 *  - The provider's `caseDescriptions` map MUST cover every case
 *    returned by `ReflectionEnum::getCases()`. Missing case keys and
 *    extra case keys (a case removed upstream) are findings.
 *  - In attribute mode, every case MUST itself carry a
 *    {@see GraphQLDescription} attribute, OR appear in the provider map
 *    if a provider claims the enum, OR neither (which is the missing-
 *    description finding above). Attribute on case + provider entry for
 *    the same case → finding (single source of truth).
 */
final class EnumDescriptionResolver
{
    /**
     * @param iterable<EnumDescriptionProvider> $providers
     */
    public function __construct(
        #[AutowireIterator(PickwareGraphqlBundle::ENUM_DESCRIPTION_PROVIDER_TAG)]
        private readonly iterable $providers,
        private readonly SchemaDocumentationFindingsAggregator $findings,
    ) {}

    /**
     * @param class-string<BackedEnum> $enumClass
     */
    public function resolve(string $enumClass, string $shortName): EnumDescription
    {
        $reflection = new ReflectionEnum($enumClass);

        $classAttribute = DescriptionResolver::read($reflection);
        if ($classAttribute->kind === DescriptionAttributeKind::Duplicate) {
            $this->findings->add(sprintf(
                'Enum "%s" (type %s): more than one #[GraphQLDescription] attribute on the enum class; pick exactly one.',
                $enumClass,
                $shortName,
            ));
        }

        $providerHits = $this->collectProviderHits($enumClass, $shortName);

        $typeDescription = $this->reconcileType(
            enumClass: $enumClass,
            shortName: $shortName,
            classAttribute: $classAttribute,
            providerHits: $providerHits,
        );

        $caseDescriptions = $this->reconcileCases(
            enumClass: $enumClass,
            shortName: $shortName,
            reflection: $reflection,
            providerHits: $providerHits,
        );

        return new EnumDescription($typeDescription, $caseDescriptions);
    }

    /**
     * @param class-string<BackedEnum> $enumClass
     * @return list<array{provider: EnumDescriptionProvider, description: EnumDescription}>
     */
    private function collectProviderHits(string $enumClass, string $shortName): array
    {
        $hits = [];
        foreach ($this->providers as $provider) {
            $hit = $provider->describe($enumClass);
            if ($hit === null) {
                continue;
            }
            $hits[] = [
                'provider' => $provider,
                'description' => $hit,
            ];
        }
        if (count($hits) > 1) {
            $names = array_map(static fn(array $h): string => $h['provider']::class, $hits);
            $this->findings->add(sprintf(
                'Enum "%s" (type %s): %d EnumDescriptionProvider implementations returned a non-null description (%s). At most one provider may claim a given enum.',
                $enumClass,
                $shortName,
                count($hits),
                implode(', ', $names),
            ));
        }

        return $hits;
    }

    /**
     * @param list<array{provider: EnumDescriptionProvider, description: EnumDescription}> $providerHits
     */
    private function reconcileType(
        string $enumClass,
        string $shortName,
        DescriptionAttribute $classAttribute,
        array $providerHits,
    ): ?string {
        $hasAttribute = $classAttribute->kind === DescriptionAttributeKind::Attribute
            || $classAttribute->kind === DescriptionAttributeKind::Duplicate;
        $providerEntry = $providerHits[0] ?? null;

        if ($hasAttribute && $providerEntry !== null) {
            $this->findings->add(sprintf(
                'Enum "%s" (type %s): documented both by a #[GraphQLDescription] attribute on the class and by provider "%s". Use only one source.',
                $enumClass,
                $shortName,
                $providerEntry['provider']::class,
            ));
        }

        if ($classAttribute->kind === DescriptionAttributeKind::Attribute) {
            return $classAttribute->description;
        }
        if ($providerEntry !== null) {
            return $providerEntry['description']->typeDescription;
        }
        if ($classAttribute->kind === DescriptionAttributeKind::Duplicate) {
            return null;
        }

        $this->findings->add(sprintf(
            'Enum "%s" (type %s): missing description. Add a #[GraphQLDescription(\'…\')] attribute to the class (or #[GraphQLDescription(null)] to explicitly opt out), or register an EnumDescriptionProvider that claims it.',
            $enumClass,
            $shortName,
        ));

        return null;
    }

    /**
     * @param ReflectionEnum<BackedEnum> $reflection
     * @param list<array{provider: EnumDescriptionProvider, description: EnumDescription}> $providerHits
     * @return array<string, ?string>
     */
    private function reconcileCases(
        string $enumClass,
        string $shortName,
        ReflectionEnum $reflection,
        array $providerHits,
    ): array {
        $providerEntry = $providerHits[0] ?? null;
        $providerCases = $providerEntry !== null ? $providerEntry['description']->caseDescriptions : null;
        $providerName = $providerEntry !== null ? $providerEntry['provider']::class : null;

        $resolved = [];
        $caseNames = [];
        foreach ($reflection->getCases() as $case) {
            $caseName = $case->getName();
            $caseNames[$caseName] = true;

            $attribute = DescriptionResolver::read($case);
            if ($attribute->kind === DescriptionAttributeKind::Duplicate) {
                $this->findings->add(sprintf(
                    'Enum "%s" (type %s), case %s: more than one #[GraphQLDescription] attribute on the case; pick exactly one.',
                    $enumClass,
                    $shortName,
                    $caseName,
                ));
            }

            $hasAttribute = $attribute->kind === DescriptionAttributeKind::Attribute
                || $attribute->kind === DescriptionAttributeKind::Duplicate;
            $providerHasCase = $providerCases !== null && array_key_exists($caseName, $providerCases);

            if ($hasAttribute && $providerHasCase) {
                $this->findings->add(sprintf(
                    'Enum "%s" (type %s), case %s: documented both by a #[GraphQLDescription] attribute on the case and by provider "%s". Use only one source.',
                    $enumClass,
                    $shortName,
                    $caseName,
                    $providerName,
                ));
            }

            if ($attribute->kind === DescriptionAttributeKind::Attribute) {
                $resolved[$caseName] = $attribute->description;

                continue;
            }
            if ($providerHasCase) {
                $resolved[$caseName] = $providerCases[$caseName];

                continue;
            }

            $resolved[$caseName] = null;
            if ($attribute->kind === DescriptionAttributeKind::Duplicate) {
                continue;
            }
            $this->findings->add(sprintf(
                'Enum "%s" (type %s), case %s: missing description. Add a #[GraphQLDescription(\'…\')] attribute to the case (or #[GraphQLDescription(null)] to explicitly opt out), or include "%s" in the provider\'s caseDescriptions map.',
                $enumClass,
                $shortName,
                $caseName,
                $caseName,
            ));
        }

        if ($providerCases !== null) {
            foreach ($providerCases as $providerCaseName => $_) {
                if (!isset($caseNames[$providerCaseName])) {
                    $this->findings->add(sprintf(
                        'Enum "%s" (type %s): provider "%s" lists case "%s" in caseDescriptions but the enum has no such case (renamed or removed upstream).',
                        $enumClass,
                        $shortName,
                        $providerName,
                        $providerCaseName,
                    ));
                }
            }
        }

        return $resolved;
    }
}
