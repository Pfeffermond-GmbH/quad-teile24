<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Execution;

use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeSet;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-request runtime context carried as the webonyx `contextValue`.
 *
 * Holds:
 *  - the Shopware {@see Context} the resolvers must use for DAL calls
 *    (so an authenticated request keeps its language / version /
 *    scope inheritance);
 *  - the {@see GraphQLAccessScopeSet} resolved from the calling Pickware
 *    GraphQL API token; the resolver wrapper consults this set for
 *    `@requiresScopes` checks;
 *  - the wrapped Shopware integration ID and Pickware token ID, mostly
 *    for logging / audit / observability — resolvers should never need
 *    to look up the token row again from these;
 *  - the {@see GraphQlApiVersion} the request was routed to, so the
 *    handful of resolvers whose shape stays identical but whose value
 *    computation changes between versions can branch explicitly. 99% of
 *    resolvers ignore it.
 *
 * Constructed once per request by the endpoint after stale-marker sync
 * and token resolution; never mutated. Resolvers receive it via the
 * standard webonyx `(parent, args, context, info)` signature.
 */
#[Exclude]
final readonly class GraphQLExecutionContext extends GraphQLCallerContext
{
    public const PROVIDED_REQUIREMENTS = [
        GraphQLCallerRequirement::ApiTokenIdentity,
        GraphQLCallerRequirement::StagedUpload,
    ];

    public function __construct(
        Context $shopwareContext,
        GraphQLAccessScopeSet $accessScopes,
        public string $tokenId,
        public string $integrationId,
        ?GraphQlApiVersion $apiVersion = null,
    ) {
        // Default to the floating unstable channel so unit tests and tools
        // that have no version awareness pick up the unfiltered view of the
        // schema. Production callers (the HTTP controller, the SDL dump
        // command) always pass an explicit version.
        parent::__construct($shopwareContext, $accessScopes, $apiVersion ?? GraphQlApiVersion::Unstable);
    }

    /**
     * Returns a clone of this context bound to a different
     * {@see GraphQlApiVersion}. Used by the HTTP entry-point after the
     * request's URL-path version has been resolved, to rebind the
     * context originally produced by the token resolver (which has no
     * routing knowledge) to the version the request actually targets.
     */
    public function withApiVersion(GraphQlApiVersion $apiVersion): self
    {
        return new self(
            shopwareContext: $this->shopwareContext,
            accessScopes: $this->accessScopes,
            tokenId: $this->tokenId,
            integrationId: $this->integrationId,
            apiVersion: $apiVersion,
        );
    }
}
