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

use GraphQL\GraphQL;
use GraphQL\Validator\DocumentValidator;
use GraphQL\Validator\Rules\DisableIntrospection;
use GraphQL\Validator\Rules\QueryComplexity;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\GraphqlBundle\Cost\FragmentCachingQueryDepth;
use Pickware\GraphqlBundle\Cost\RequestCostMetrics;
use Pickware\GraphqlBundle\PickwareGraphqlIntrospectionProdFeatureFlag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds the validation rule set applied per request by the GraphQL
 * HTTP controller.
 *
 * The provider hands back a {@see RequestCostMetrics} bundle so the
 * controller can:
 *
 *  - feed the rules into {@see GraphQL::executeQuery},
 *  - read the resulting complexity off the same {@see QueryComplexity}
 *    rule once execution has finished and emit it as
 *    `extensions.cost`.
 *
 * On top of the standard webonyx structural rules
 * ({@see DocumentValidator::defaultRules()}) the provider always adds:
 *
 *  - {@see QueryComplexity} bound to the configured max,
 *  - {@see FragmentCachingQueryDepth} bound to the configured max,
 *
 * and adds {@see DisableIntrospection} in production environments to
 * keep customer schemas private.
 */
final class ValidationRulesProvider
{
    // Structural ceiling: forces pagination before the per-tenant rate limit bucket (size 20000) applies.
    public const DEFAULT_MAX_COMPLEXITY = 5000;
    public const DEFAULT_MAX_DEPTH = 15;

    /**
     * The Symfony env names that count as production for the purpose of
     * disabling introspection. `staging` is intentionally excluded so QA
     * environments can still introspect the schema.
     */
    private const PROD_ENVIRONMENTS = ['prod'];

    public function __construct(
        // Wired from `%kernel.environment%` so the introspection switch follows Symfony's environment.
        #[Autowire('%kernel.environment%')]
        private readonly string $kernelEnvironment = 'dev',
        private readonly int $maxComplexity = self::DEFAULT_MAX_COMPLEXITY,
        private readonly int $maxDepth = self::DEFAULT_MAX_DEPTH,
        // Null in unit tests; when present, an active introspection flag overrides the prod environment ban so support
        // can debug a live tenant's schema without redeploying.
        private readonly ?FeatureFlagService $featureFlagService = null,
    ) {}

    /**
     * @param array<string, mixed>|null $variables
     */
    public function forRequest(?array $variables): RequestCostMetrics
    {
        // QueryComplexity is stateful — a fresh instance per request is
        // required so reading `getQueryComplexity()` after execution
        // returns the score for *this* request only.
        $complexity = new QueryComplexity($this->maxComplexity);
        $complexity->setRawVariableValues($variables ?? []);

        $rules = array_values(DocumentValidator::defaultRules());
        $rules[] = $complexity;
        $rules[] = new FragmentCachingQueryDepth($this->maxDepth);

        if ($this->isIntrospectionDisabled()) {
            $rules[] = new DisableIntrospection(DisableIntrospection::ENABLED);
        }

        return new RequestCostMetrics(
            rules: $rules,
            complexityRule: $complexity,
            maxComplexity: $this->maxComplexity,
            maxDepth: $this->maxDepth,
        );
    }

    private function isIntrospectionDisabled(): bool
    {
        if (!in_array($this->kernelEnvironment, self::PROD_ENVIRONMENTS, true)) {
            return false;
        }

        return !($this->featureFlagService?->isActive(PickwareGraphqlIntrospectionProdFeatureFlag::NAME) ?? false);
    }
}
