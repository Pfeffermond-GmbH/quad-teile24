<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Telemetry;

use Mcp\Schema\JsonRpc\Error;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\Result\CallToolResult;

enum McpToolCallOutcome: string
{
    case Success = 'success';
    case ToolError = 'tool_error';
    case RequestError = 'request_error';
    case MissingPrivilege = 'missing_privilege';

    /**
     * @param Response<mixed>|Error $result
     */
    public static function fromResult(Response|Error $result): self
    {
        if ($result instanceof Error) {
            return self::RequestError;
        }

        return $result->result instanceof CallToolResult && $result->result->isError ? self::ToolError : self::Success;
    }
}
