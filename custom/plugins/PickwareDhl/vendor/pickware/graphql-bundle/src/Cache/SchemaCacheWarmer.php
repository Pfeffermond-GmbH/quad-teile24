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

use Pickware\GraphqlBundle\Schema\SchemaProvider;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * Compiles and writes the precomputed {@see SchemaBlueprint} during
 * `bin/console cache:warmup`, so deployment artifacts (e.g. baked Docker
 * images for ephemeral cloud workers) ship with a ready-to-use schema
 * cache file. The same file is also produced lazily on first request by
 * {@see SchemaProvider}, so on-prem
 * installations that never run `cache:warmup` still pay the compile
 * cost only once per cache lifetime.
 *
 * Marked optional: a failure to compile the schema during warmup must
 * not break unrelated cache-warmup steps. The first GraphQL request
 * will surface the failure with full error context.
 */
final class SchemaCacheWarmer implements CacheWarmerInterface
{
    public function __construct(
        private readonly SchemaBlueprintCompiler $compiler,
        private readonly SchemaCache $cache,
    ) {}

    public function isOptional(): bool
    {
        return true;
    }

    /**
     * @return array<int, string>
     */
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        $blueprint = $this->compiler->compile();
        $this->cache->write($blueprint);

        return [];
    }
}
