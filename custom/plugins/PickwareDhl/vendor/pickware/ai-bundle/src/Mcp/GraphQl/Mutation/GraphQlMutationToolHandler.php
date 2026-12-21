<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\GraphQl\Mutation;

use LogicException;
use Mcp\Schema\Request\CallToolRequest;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Server\RequestContext;
use Pickware\AiBundle\Mcp\Tool\McpToolFeatureFlags;

/**
 * Runs every tool GraphQlMutationToolProvider generates. The tools share this handler, so it reads which mutation to run
 * from the name of the called tool.
 */
#[McpToolFeatureFlags(allOf: [GraphQlMutationToolsDevFeatureFlag::NAME])]
class GraphQlMutationToolHandler
{
    public function __construct(private readonly GraphQlMutationExecutor $executor) {}

    public function __invoke(RequestContext $context): CallToolResult
    {
        $request = $context->getRequest();
        if (!$request instanceof CallToolRequest) {
            throw new LogicException('A GraphQL mutation tool runs only for a tool call.');
        }

        return $this->executor->execute(
            $request->name,
            array_diff_key($request->arguments, ['_meta' => true]),
        );
    }
}
