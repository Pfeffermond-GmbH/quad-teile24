<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA68828p725f2w;

use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Mcp\Context\McpContextProvider;
use Shopware\Core\Framework\Mcp\McpException;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * @internal
 */
#[Package('framework')]
class PatchedMcpContextProvider extends McpContextProvider
{
    public const MISSING_AUTHENTICATION_CONTEXT_CODE = 'MCP__MISSING_AUTHENTICATION_CONTEXT';

    public const MISSING_AUTHENTICATION_CONTEXT_MESSAGE = 'The MCP request is not authenticated: no authenticated API context was resolved for the request.';

    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
        parent::__construct($requestStack);
    }

    public function getContext(): Context
    {
        $request = $this->requestStack->getMainRequest();

        // No HTTP request at all: CLI / stdio transport, where the system context is expected.
        if ($request === null) {
            return Context::createCLIContext();
        }

        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);

        if ($context instanceof Context && $context->getSource() instanceof AdminApiSource) {
            return $context;
        }

        // Over HTTP only an Admin API source is accepted, because Context::isAllowed() grants every privilege to any other source.
        throw new McpException(
            Response::HTTP_UNAUTHORIZED,
            self::MISSING_AUTHENTICATION_CONTEXT_CODE,
            self::MISSING_AUTHENTICATION_CONTEXT_MESSAGE,
        );
    }
}
