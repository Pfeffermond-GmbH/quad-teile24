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

use GraphQL\Language\DirectiveLocation;
use GraphQL\Type\Definition\Directive;
use GraphQL\Type\Definition\Type;
use Pickware\GraphqlBundle\Execution\GraphQLExecutionContext;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Custom GraphQL directive `@requiresScopes(anyOf: [String!], allOf:
 * [String!])` documenting the {@see GraphQLAccessCapability} strings a
 * caller must hold to invoke a field.
 *
 * Both `anyOf` and `allOf` carry capability strings of the form
 * `<technical_name>:<level>` (e.g. `supplier_orders:read`,
 * `goods_receipts:write`). Read access on a generated entity field uses
 * `anyOf` so cross-feature entities (such as products) can be exposed
 * under any of several scopes; mutations use `allOf` so a multi-scope
 * write requires every listed write capability.
 *
 * The directive is purely declarative on the wire — the runtime gate
 * lives in {@see ScopeAuthorizationService} and
 * consults the {@see GraphQLExecutionContext}'s resolved
 * {@see GraphQLAccessScopeSet}.
 */
#[Exclude]
final class RequiresScopesDirective
{
    public const NAME = 'requiresScopes';
    public const ARG_ANY_OF = 'anyOf';
    public const ARG_ALL_OF = 'allOf';

    private static ?Directive $instance = null;

    public static function instance(): Directive
    {
        return self::$instance ??= new Directive([
            'name' => self::NAME,
            'description' => 'Documents the access-scope capabilities a caller must hold to invoke this field. `anyOf` succeeds when the caller holds at least one of the listed capabilities; `allOf` requires every listed capability.',
            'locations' => [DirectiveLocation::FIELD_DEFINITION],
            'args' => [
                self::ARG_ANY_OF => [
                    'type' => Type::listOf(Type::nonNull(Type::string())),
                    'description' => 'Capability strings (`<technical_name>:<level>`). The caller must hold at least one entry.',
                ],
                self::ARG_ALL_OF => [
                    'type' => Type::listOf(Type::nonNull(Type::string())),
                    'description' => 'Capability strings (`<technical_name>:<level>`). The caller must hold every entry.',
                ],
            ],
        ]);
    }
}
