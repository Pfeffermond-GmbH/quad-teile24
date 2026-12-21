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

use Attribute;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Attribute placed on a `MutationController` method to declare the
 * write access scopes the caller must hold to invoke the
 * mutation. Multiple scopes are evaluated as a conjunction (AND), which
 * is the SDL contract emitted as
 * `@requiresScopes(allOf: ["a:write", "b:write"])`.
 *
 * v1 mutations are write-level only. If a future mutation needs a mix
 * of `read` and `write` requirements, introduce an explicit attribute
 * shape then; do not pre-design that surface here.
 *
 * Example:
 * ```php
 * #[RequiresGraphQLAccessScopes([
 *     SupplierOrdersAccessScope::class,
 *     GoodsReceiptsAccessScope::class,
 * ])]
 * public function createGoodsReceiptFromSupplierOrder(...) {}
 * ```
 */
#[Exclude]
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class RequiresGraphQLAccessScopes
{
    /**
     * @param non-empty-list<class-string<GraphQLAccessScope>> $scopes
     */
    public function __construct(public array $scopes)
    {
        if ($scopes === []) {
            throw new InvalidArgumentException(
                '#[RequiresGraphQLAccessScopes] requires at least one scope class. '
                . 'A mutation without scope requirements must omit the attribute entirely.',
            );
        }

        foreach ($scopes as $scopeClass) {
            if (!is_string($scopeClass) || !is_a($scopeClass, GraphQLAccessScope::class, true)) {
                throw new InvalidArgumentException(sprintf(
                    '#[RequiresGraphQLAccessScopes] entries must be class strings implementing %s; got %s.',
                    GraphQLAccessScope::class,
                    get_debug_type($scopeClass),
                ));
            }
        }
    }
}
