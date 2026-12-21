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

use GraphQL\Error\Error;
use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\Node;
use GraphQL\Language\AST\NodeKind;
use GraphQL\Validator\QueryValidationContext;
use GraphQL\Validator\Rules\ValidationRule;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Refuses a document that selects a field whose requirements the caller does not meet, before anything runs, so that
 * such a field fails as invalid instead of during execution.
 */
#[Exclude]
final class CallerRequirementsRule extends ValidationRule
{
    public function __construct(private readonly GraphQLCallerContext $caller) {}

    public function getVisitor(QueryValidationContext $context): array
    {
        return [
            NodeKind::FIELD => function(Node $node) use ($context): void {
                assert($node instanceof FieldNode);
                $field = $context->getFieldDef();
                if ($field === null || FieldCallerRequirements::areMetBy($field, $this->caller->providedRequirements())) {
                    return;
                }
                $context->reportError(new Error(
                    sprintf(
                        'Field "%s" is not available to this caller: it needs %s.',
                        $field->name,
                        implode(', ', array_map(
                            fn(GraphQLCallerRequirement $requirement): string => str_replace('_', ' ', $requirement->value),
                            FieldCallerRequirements::of($field),
                        )),
                    ),
                    [$node],
                ));
            },
        ];
    }
}
