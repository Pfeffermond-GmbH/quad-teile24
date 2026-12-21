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

use LogicException;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Single seam for extracting the Shopware {@see Context} from the
 * webonyx `contextValue` parameter resolvers receive.
 *
 * The HTTP endpoint installs a {@see GraphQLExecutionContext} as
 * `contextValue` after authenticating the request.
 * Standalone schema-build tests and legacy callers may still hand in a
 * raw {@see Context} directly; both shapes are accepted.
 *
 * Anything else is a programmer error and throws: silently falling back
 * to {@see Context::createDefaultContext()} would implicitly switch the
 * resolver chain to the system scope, bypassing the calling token's
 * access scopes and the platform's DAL ACL enforcement.
 */
#[Exclude]
final class ContextResolver
{
    public static function shopwareContextFrom(mixed $contextValue): Context
    {
        if ($contextValue instanceof GraphQLCallerContext) {
            return $contextValue->shopwareContext;
        }
        if ($contextValue instanceof Context) {
            return $contextValue;
        }

        throw new LogicException(sprintf(
            'GraphQL resolver received an unsupported context value of type "%s". '
            . 'Expected %s (production HTTP endpoint) or %s (test harness). '
            . 'Falling back to Context::createDefaultContext() would implicitly '
            . 'escalate to the system scope and is not allowed.',
            get_debug_type($contextValue),
            GraphQLExecutionContext::class,
            Context::class,
        ));
    }
}
