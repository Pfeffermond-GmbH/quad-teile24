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

use Pickware\GraphqlBundle\Exposure\InlinedAssociationExposureExtension;
use Pickware\GraphqlBundle\Schema\Resolver\InlinedAssociationFieldResolver;
use Pickware\GraphqlBundle\Schema\Resolver\InlinedPriceCollectionFieldResolver;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Runtime-resolution metadata for a single field contributed by an
 * {@see InlinedAssociationExposureExtension}. The matching scalar
 * {@see FieldBlueprint} carries the SDL shape; this spec is consumed by
 * {@see SchemaBuilder} to materialise the corresponding resolver — an
 * {@see InlinedAssociationFieldResolver}, or an
 * {@see InlinedPriceCollectionFieldResolver} when `$kind` says the field
 * is a price map — and inject it as a field override keyed by
 * `$graphqlName`.
 *
 * Plain readonly value object with `__set_state()` so the enclosing
 * {@see SchemaBlueprint} stays `var_export()`-friendly.
 */
#[Exclude]
final class InlinedAssociationFieldSpec
{
    public function __construct(
        public readonly string $graphqlName,
        public readonly string $associationPropertyName,
        public readonly string $sourcePropertyName,
        public readonly ScalarKind $kind,
        public readonly ?string $fkTargetTypeName = null,
    ) {}

    /**
     * @param array{
     *     graphqlName: string,
     *     associationPropertyName: string,
     *     sourcePropertyName: string,
     *     kind: ScalarKind,
     *     fkTargetTypeName?: string|null,
     * } $state
     */
    public static function __set_state(array $state): self
    {
        return new self(
            graphqlName: $state['graphqlName'],
            associationPropertyName: $state['associationPropertyName'],
            sourcePropertyName: $state['sourcePropertyName'],
            kind: $state['kind'],
            fkTargetTypeName: $state['fkTargetTypeName'] ?? null,
        );
    }
}
