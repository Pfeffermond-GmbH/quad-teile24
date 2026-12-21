<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\AccessScope;

use Closure;
use GraphQL\Type\Definition\ResolveInfo;
use Pickware\GraphqlBundle\Error\GraphQLForbiddenException;
use Pickware\GraphqlBundle\Execution\GraphQLCallerContext;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Webonyx field resolver that runs the {@see ScopeAuthorizationService}
 * gate before delegating to the inner resolver. The single central
 * wrapper covers root entity fields, root
 * connections, mutations, and any custom resolver wired through the
 * schema builder; there are no separate root vs. nested wrapper modes.
 *
 * `requiredAnyOf` and `requiredAllOf` carry the materialised capability
 * lists exactly as printed in the SDL via
 * {@see RequiresScopesDirective}. An empty `anyOf` is treated as
 * "no constraint" so wrapping a field that has no scope declaration is
 * a safe no-op; the same goes for `allOf`. When both lists are present
 * the wrapper enforces them as a conjunction (all of `allOf` AND any of
 * `anyOf`).
 *
 * Implemented as a `final readonly` invokable class so stack
 * traces and profilers see the wrapper by name, and so per-field
 * binding state stays explicit — instances are created at schema-build
 * time, not registered as DI services.
 */
#[Exclude]
final readonly class ScopeGuardedResolver
{
    /**
     * @param list<GraphQLAccessCapability> $requiredAnyOf
     * @param list<GraphQLAccessCapability> $requiredAllOf
     * @param Closure $inner Called with the same arguments the wrapper
     *                       receives. Mutation resolvers only receive
     *                       `(root, args, context)`; field resolvers
     *                       additionally receive a `ResolveInfo`.
     */
    private function __construct(
        public ScopeAuthorizationService $authorizationService,
        public array $requiredAnyOf,
        public array $requiredAllOf,
        private Closure $inner,
    ) {}

    /**
     * Mirrors webonyx's resolver signature. `ResolveInfo` is optional so
     * the same wrapper handles both field resolvers (which always receive
     * the info object) and mutation resolvers (which can be invoked with
     * just `root, args, context`).
     *
     * @param array<string, mixed> $args
     */
    public function __invoke(mixed $root, array $args, GraphQLCallerContext $context, ?ResolveInfo $info = null): mixed
    {
        if ($this->requiredAllOf !== []) {
            $this->authorizationService->ensureAllOf($context, $this->requiredAllOf);
        }
        if ($this->requiredAnyOf !== []) {
            $this->authorizationService->ensureAnyOf($context, $this->requiredAnyOf);
        }

        return $info === null ? ($this->inner)($root, $args, $context) : ($this->inner)($root, $args, $context, $info);
    }

    /**
     * Convenience constructor for fields that only declare one of the
     * two modes (the common case). Throws a {@see GraphQLForbiddenException}
     * builder won't reach the resolver if the constructor's preconditions
     * are violated, but the named constructor keeps the call sites in the
     * schema builder readable.
     *
     * @param list<GraphQLAccessCapability> $required
     */
    public static function anyOf(
        ScopeAuthorizationService $authorizationService,
        array $required,
        callable $inner,
    ): self {
        return new self($authorizationService, $required, [], Closure::fromCallable($inner));
    }

    /**
     * @param list<GraphQLAccessCapability> $required
     */
    public static function allOf(
        ScopeAuthorizationService $authorizationService,
        array $required,
        callable $inner,
    ): self {
        return new self($authorizationService, [], $required, Closure::fromCallable($inner));
    }

    /**
     * Use when a field declares both an `anyOf` and an `allOf` capability list:
     * the wrapper enforces them as a conjunction (all of `allOf` AND any of `anyOf`).
     *
     * @param list<GraphQLAccessCapability> $requiredAnyOf
     * @param list<GraphQLAccessCapability> $requiredAllOf
     */
    public static function bothOf(
        ScopeAuthorizationService $authorizationService,
        array $requiredAnyOf,
        array $requiredAllOf,
        callable $inner,
    ): self {
        return new self($authorizationService, $requiredAnyOf, $requiredAllOf, Closure::fromCallable($inner));
    }
}
