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

use GraphQL\Type\Schema;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\FeatureFlagBundle\FeatureFlagType;
use Pickware\GraphqlBundle\Cache\SchemaBlueprint;
use Pickware\GraphqlBundle\Cache\SchemaBlueprintCompiler;
use Pickware\GraphqlBundle\Cache\SchemaCache;
use Pickware\GraphqlBundle\Cache\SchemaCacheWarmer;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Exposure\EntityExposure;
use Pickware\GraphqlBundle\FeatureFlag\FeatureFlagGates;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;

/**
 * Provides the unified GraphQL {@see Schema} consumed by the HTTP
 * controller and the SDL dump command.
 *
 * Lookup order on every call to {@see Schema()}:
 *
 * 1. **Per-version in-process memo** — set on first build per worker per
 *    requested version, deployment and set of active development feature
 *    flags, so a long-running PHP-FPM process never rebuilds the same
 *    schema twice within its lifetime.
 * 2. **Shared blueprint memo** — loaded once per worker, version-agnostic.
 *    The blueprint carries all metadata, including per-entity / per-field
 *    `sinceVersion` and `removedInVersion` annotations.
 * 3. **Disk cache hit** — load the precomputed
 *    {@see SchemaBlueprint} via {@see SchemaCache::read()}. This is the
 *    cold-start path for ephemeral cloud workers: deployment artifacts
 *    ship with the cache file already populated by
 *    {@see SchemaCacheWarmer}.
 * 4. **Lazy compile + write** — on a cold cache (typical first request
 *    after `cache:clear` for on-prem installations), walk every
 *    registered {@see EntityExposure}
 *    via {@see SchemaBlueprintCompiler}, write the result through
 *    {@see SchemaCache::write()}, and continue with the freshly-built
 *    blueprint.
 *
 * The webonyx Schema object itself is rebuilt per worker per version
 * because its resolvers / complexity callbacks are PHP closures and
 * therefore not `var_export`-friendly. The Blueprint contains all the
 * field-mapping decisions, so rebuilding from a cache hit only re-binds
 * closures around precomputed metadata — no DAL introspection involved.
 *
 * The per-version `Schema` materialization is lazy because realistic
 * request distribution is heavily skewed towards the latest stable
 * version plus `unstable`: older supported versions hit infrequently and
 * never warrant eager preloading.
 */
final class SchemaProvider
{
    private ?SchemaBlueprint $blueprint = null;

    /** @var array<string, Schema> */
    private array $schemasByVersionDeploymentAndFeatureFlags = [];

    public function __construct(
        private readonly SchemaBuilder $schemaBuilder,
        private readonly SchemaBlueprintCompiler $compiler,
        private readonly SchemaCache $cache,
        private readonly BlueprintVisibilityFilter $visibilityFilter,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    // The Cloud default keeps callers released before deployments existed working; they all served the Cloud schema.
    public function schema(GraphQlApiVersion $version, GraphQlDeployment $deployment = GraphQlDeployment::Cloud): Schema
    {
        return $this->schemaFor($version, $deployment, FeatureFlagGates::openFor($this->activeDevelopmentFeatureFlagNames()));
    }

    // The schema the committed SDL describes: every gated element is part of it, whatever its flag's state here.
    public function schemaForSdl(GraphQlApiVersion $version, GraphQlDeployment $deployment): Schema
    {
        return $this->schemaFor($version, $deployment, FeatureFlagGates::allOpen());
    }

    private function schemaFor(GraphQlApiVersion $version, GraphQlDeployment $deployment, FeatureFlagGates $featureFlagGates): Schema
    {
        $key = $version->value . '|' . $deployment->value . '|' . $featureFlagGates->cacheKey();
        if (isset($this->schemasByVersionDeploymentAndFeatureFlags[$key])) {
            return $this->schemasByVersionDeploymentAndFeatureFlags[$key];
        }

        $filteredBlueprint = $this->visibilityFilter->filter($this->blueprint(), $version, $deployment, $featureFlagGates);
        $schema = $this->schemaBuilder->build($filteredBlueprint, $version, $deployment, $featureFlagGates);
        $this->schemasByVersionDeploymentAndFeatureFlags[$key] = $schema;

        return $schema;
    }

    /**
     * @return list<string>
     */
    private function activeDevelopmentFeatureFlagNames(): array
    {
        $names = [];
        foreach ($this->featureFlagService->getFeatureFlags() as $featureFlag) {
            if ($featureFlag->getType() === FeatureFlagType::Development && $featureFlag->isActive()) {
                $names[] = $featureFlag->getName();
            }
        }

        return $names;
    }

    private function blueprint(): SchemaBlueprint
    {
        if ($this->blueprint !== null) {
            return $this->blueprint;
        }

        $blueprint = $this->cache->read();
        if ($blueprint === null) {
            $blueprint = $this->compiler->compile();
            $this->cache->write($blueprint);
        }

        $this->blueprint = $blueprint;

        return $blueprint;
    }
}
