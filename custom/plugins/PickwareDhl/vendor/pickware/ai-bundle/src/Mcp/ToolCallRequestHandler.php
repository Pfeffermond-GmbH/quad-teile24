<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use LogicException;
use Mcp\Capability\Registry\ReferenceHandler;
use Mcp\Capability\RegistryInterface;
use Mcp\Exception\ToolNotFoundException;
use Mcp\Schema\JsonRpc\Error;
use Mcp\Schema\JsonRpc\MessageInterface;
use Mcp\Schema\JsonRpc\Request;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\Request\CallToolRequest;
use Mcp\Server\Handler\Request\CallToolHandler;
use Mcp\Server\Handler\Request\RequestHandlerInterface;
use Mcp\Server\Session\SessionInterface;
use Pickware\AiBundle\AuditLog\PickwareAiAuditLogScopes;
use Pickware\AiBundle\Mcp\Telemetry\McpToolCallOutcome;
use Pickware\AiBundle\Mcp\Telemetry\McpToolCallTelemetry;
use Pickware\AuditLogBundle\Recording\AuditLogRecorder;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Shopware\Core\Profiling\Profiler;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Adds the MCP tracing attributes defined in the OpenTelemetry semantic conventions.
 * https://opentelemetry.io/docs/specs/semconv/gen-ai/mcp/
 *
 * @implements RequestHandlerInterface<mixed>
 */
class ToolCallRequestHandler implements RequestHandlerInterface
{
    private const SPAN_CATEGORY = 'pickware.ai.mcp';
    private const GEN_AI_OPERATION_EXECUTE_TOOL = 'execute_tool';
    private const MISSING_PRIVILEGE_MESSAGE = 'Missing privilege to call tool. The user\'s ACL role lacks the tool permission "%s" (%s). An administrator grants it in the role\'s permissions under Pickware AI > MCP mutation tools.';

    // Written by the SDK's InitializeHandler
    private const SESSION_PROTOCOL_VERSION_KEY = 'protocol_version';

    private readonly CallToolHandler $callToolHandler;
    private readonly RequestStack $requestStack;

    public function __construct(
        #[Autowire(service: 'pickware_ai.mcp.registry')]
        private readonly RegistryInterface $registry,
        #[Autowire(service: 'pickware_ai.mcp.tool_container')]
        ContainerInterface $toolServiceLocator,
        LoggerInterface $logger,
        RequestStack $requestStack,
        private readonly McpToolPrivilegeChecker $mcpToolPrivilegeChecker,
        private readonly ShopwareContextResolver $shopwareContextResolver,
        private readonly McpToolCallTelemetry $mcpToolCallTelemetry,
        private readonly AuditLogRecorder $auditLogRecorder,
    ) {
        $this->requestStack = $requestStack;

        // The MCP SDK instantiates CallToolHandler inside Server\Builder, so we re-create it here against Pickware's private registry and tool locator instead of decorating a Symfony service.
        $this->callToolHandler = new CallToolHandler($registry, new ReferenceHandler($toolServiceLocator), $logger);
    }

    public function supports(Request $request): bool
    {
        return $request instanceof CallToolRequest;
    }

    /**
     * @return Response<mixed>|Error
     */
    public function handle(Request $request, SessionInterface $session): Response|Error
    {
        \assert($request instanceof CallToolRequest);

        $deniedToolPermission = $this->mcpToolPrivilegeChecker->getDeniedToolPermission($request->name);
        if ($deniedToolPermission !== null) {
            $this->mcpToolCallTelemetry->reportToolCall($request->name, McpToolCallOutcome::MissingPrivilege);

            return Error::forServerError(
                sprintf(self::MISSING_PRIVILEGE_MESSAGE, $deniedToolPermission['title'], $deniedToolPermission['technicalName']),
                $request->getId(),
            );
        }

        if ($this->isMutationTool($request->name)) {
            $httpRequest = $this->requestStack->getCurrentRequest() ?? throw new LogicException('A mutation tool call must arrive over HTTP to be audited.');
            $result = $this->auditLogRecorder->runInScope(
                PickwareAiAuditLogScopes::forToolCall($this->registry->getTool($request->name)->tool, $httpRequest),
                $this->shopwareContextResolver->getContext(),
                fn(): Response|Error => $this->callTool($request, $session),
            );
        } else {
            $result = $this->callTool($request, $session);
        }
        // Reported after the audit log scope, so that telemetry writes never become part of an audited tool call.
        $this->mcpToolCallTelemetry->reportToolCall($request->name, McpToolCallOutcome::fromResult($result));

        return $result;
    }

    /**
     * @return Response<mixed>|Error
     */
    private function callTool(CallToolRequest $request, SessionInterface $session): Response|Error
    {
        return Profiler::trace(
            sprintf('%s %s', CallToolRequest::getMethod(), $request->name),
            fn(): Response|Error => $this->callToolHandler->handle($request, $session),
            self::SPAN_CATEGORY,
            $this->buildSpanAttributes($request, $session),
        );
    }

    // An unknown or switched-off tool is not called at all, so there is nothing to audit.
    private function isMutationTool(string $toolName): bool
    {
        try {
            return $this->registry->getTool($toolName)->tool->annotations?->readOnlyHint !== true;
        } catch (ToolNotFoundException) {
            return false;
        }
    }

    private static function getNegotiatedProtocolVersion(SessionInterface $session): string
    {
        $protocolVersion = $session->get(self::SESSION_PROTOCOL_VERSION_KEY);

        return is_string($protocolVersion) ? $protocolVersion : MessageInterface::PROTOCOL_VERSION->value;
    }

    /**
     * @return array<string, int|string>
     */
    private function buildSpanAttributes(CallToolRequest $request, SessionInterface $session): array
    {
        $attributes = [
            'mcp.method.name' => CallToolRequest::getMethod(),
            'gen_ai.operation.name' => self::GEN_AI_OPERATION_EXECUTE_TOOL,
            'gen_ai.tool.name' => $request->name,
            'jsonrpc.request.id' => (string) $request->getId(),
            'mcp.session.id' => $session->getId()->toRfc4122(),
            'mcp.protocol.version' => self::getNegotiatedProtocolVersion($session),
        ];

        $currentRequest = $this->requestStack->getCurrentRequest();
        if ($currentRequest === null) {
            $attributes['network.transport'] = 'pipe';

            return $attributes;
        }

        $attributes['network.transport'] = 'tcp';
        $attributes['network.protocol.name'] = 'http';
        $protocolVersion = $currentRequest->getProtocolVersion();
        if (str_starts_with($protocolVersion, 'HTTP/')) {
            $protocolVersion = mb_substr($protocolVersion, 5);
        }
        $attributes['network.protocol.version'] = $protocolVersion;

        $clientAddress = $currentRequest->getClientIp();
        if ($clientAddress !== null) {
            $attributes['client.address'] = $clientAddress;
        }

        $clientPort = $currentRequest->server->filter('REMOTE_PORT', filter: FILTER_VALIDATE_INT, options: FILTER_NULL_ON_FAILURE);
        if (is_int($clientPort) && $clientPort > 0) {
            $attributes['client.port'] = $clientPort;
        }

        return $attributes;
    }
}
