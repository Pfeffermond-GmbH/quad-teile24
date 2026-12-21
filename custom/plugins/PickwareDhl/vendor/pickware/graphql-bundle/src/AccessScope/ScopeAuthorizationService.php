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

use Pickware\GraphqlBundle\Error\GraphQLForbiddenException;
use Pickware\GraphqlBundle\Execution\GraphQLCallerContext;

/**
 * Runtime gate for the `@requiresScopes` directive: matches the caller's
 * {@see GraphQLAccessScopeSet} against the capabilities declared on a field.
 */
final class ScopeAuthorizationService
{
    /**
     * @param iterable<GraphQLAccessCapability|string> $required
     */
    public function isAllowedAnyOf(GraphQLCallerContext $context, iterable $required): bool
    {
        $required = $this->materialise($required);
        if ($required === []) {
            return true;
        }

        foreach ($required as $capability) {
            if ($this->holds($context->accessScopes, $capability)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param iterable<GraphQLAccessCapability|string> $required
     */
    public function isAllowedAllOf(GraphQLCallerContext $context, iterable $required): bool
    {
        $required = $this->materialise($required);
        if ($required === []) {
            return true;
        }

        foreach ($required as $capability) {
            if (!$this->holds($context->accessScopes, $capability)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param iterable<GraphQLAccessCapability|string> $required
     */
    public function ensureAnyOf(GraphQLCallerContext $context, iterable $required): void
    {
        $required = $this->materialise($required);
        if ($this->isAllowedAnyOf($context, $required)) {
            return;
        }

        throw $this->forbidden($required, 'anyOf');
    }

    /**
     * @param iterable<GraphQLAccessCapability|string> $required
     */
    public function ensureAllOf(GraphQLCallerContext $context, iterable $required): void
    {
        $required = $this->materialise($required);
        if ($this->isAllowedAllOf($context, $required)) {
            return;
        }

        throw $this->forbidden($required, 'allOf');
    }

    /**
     * @param iterable<GraphQLAccessCapability|string> $required
     * @return list<GraphQLAccessCapability>
     */
    private function materialise(iterable $required): array
    {
        $materialised = [];
        foreach ($required as $capability) {
            $materialised[] = $capability instanceof GraphQLAccessCapability ? $capability : GraphQLAccessCapability::fromString($capability);
        }

        return $materialised;
    }

    private function holds(GraphQLAccessScopeSet $scopes, GraphQLAccessCapability $capability): bool
    {
        return match ($capability->level) {
            AccessLevel::Read => $scopes->hasRead($capability->technicalName),
            AccessLevel::Write => $scopes->hasWrite($capability->technicalName),
        };
    }

    /**
     * @param list<GraphQLAccessCapability> $required
     */
    private function forbidden(array $required, string $mode): GraphQLForbiddenException
    {
        $strings = array_map(fn(GraphQLAccessCapability $capability): string => $capability->toString(), $required);

        return new GraphQLForbiddenException(
            sprintf('Missing required %s access scopes: %s.', $mode, implode(', ', $strings)),
            [
                'requiredScopes' => $strings,
                'mode' => $mode,
            ],
        );
    }
}
