<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Resolver;

use GraphQL\Type\Definition\ResolveInfo;
use Pickware\GraphqlBundle\Cache\EntityBlueprint;
use Pickware\GraphqlBundle\Execution\ContextResolver;
use Pickware\GraphqlBundle\Exposure\ConnectionResolver;
use Pickware\GraphqlBundle\Filter\FilterInputToCriteriaTranslator;
use Pickware\GraphqlBundle\Pagination\ConnectionResult;
use Pickware\GraphqlBundle\Pagination\KeysetConnectionExecutor;
use Pickware\GraphqlBundle\Schema\ResolveInfoToCriteria;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Per-field resolver for the auto-generated
 * `<entitysPlural>(first: Int, after: String, filter: ...): <Entity>Connection`
 * root field.
 *
 * Replaces the inline
 * `static fn(...)` previously constructed in
 * {@see SchemaBuilder::buildExposureRootFields()}
 * for every exposure. Each instance binds one entity blueprint, the
 * resolved DAL definition, the per-exposure eager-load configuration
 * and the optional hand-tuned `customListResolver` on `final readonly`
 * properties so:
 *
 *  - stack traces and profilers identify the resolver by class name +
 *    bound entity instead of an anonymous closure,
 *  - resolver behaviour is unit-testable by class name,
 *  - the central scope wrapper at field-registration time still wraps
 *    `__invoke()` the same way it would have wrapped the old closure.
 *
 * Authorization is enforced by the access-scope wrapper around this
 * resolver — there is no per-resolver right gate.
 *
 * Lifecycle: instances are created per field via `new` inside the
 * `SchemaBuilder` (not registered as DI services). Shared infrastructure
 * (`KeysetConnectionExecutor`, `ResolveInfoToCriteria`,
 * `FilterInputToCriteriaTranslator`) is injected through the constructor;
 * per-field state stays on `final readonly` properties.
 */
#[Exclude]
final readonly class RootConnectionResolver
{
    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<string> $eagerLoadDefaults
     */
    public function __construct(
        private KeysetConnectionExecutor $keysetConnectionExecutor,
        private ResolveInfoToCriteria $resolveInfoToCriteria,
        private FilterInputToCriteriaTranslator $filterTranslator,
        private EntityBlueprint $entity,
        private EntityDefinition $definition,
        private array $eagerLoadDefaults,
        private ?ConnectionResolver $customListResolver,
    ) {}

    /**
     * @param array{first?: int|null, after?: string|null, filter?: array<string, mixed>|null} $arguments
     *
     * @return ConnectionResult<Entity>
     */
    public function __invoke(
        mixed $rootValue,
        array $arguments,
        mixed $context,
        ResolveInfo $resolveInfo,
    ): ConnectionResult {
        $shopwareContext = ContextResolver::shopwareContextFrom($context);

        $criteria = new Criteria();
        foreach ($this->eagerLoadDefaults as $association) {
            $criteria->addAssociation($association);
        }
        $this->resolveInfoToCriteria->applyTo($criteria, $resolveInfo, $this->definition);

        if (isset($arguments['filter']) && is_array($arguments['filter'])) {
            /** @var array<string, mixed> $filterInput */
            $filterInput = $arguments['filter'];
            $this->filterTranslator->applyTo($criteria, $this->entity, $filterInput);
        }

        if ($this->customListResolver !== null) {
            // hand-tuned listResolver short-circuits the
            // default Connection resolver. The framework still ran ACL,
            // ResolveInfo eager loading, and filter translation so the
            // implementer only needs to honour the prepared Criteria
            // (or replace it with DBAL).
            return $this->customListResolver->resolve($criteria, $shopwareContext, $arguments);
        }

        return $this->keysetConnectionExecutor->execute(
            $this->entity,
            $criteria,
            $shopwareContext,
            $arguments,
        );
    }
}
