<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA68828p725f2w;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Mcp\Context\StoreApiMcpContextProvider;
use Shopware\Core\Framework\Mcp\McpException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * @internal
 */
#[Package('framework')]
class PatchedStoreApiMcpContextProvider extends StoreApiMcpContextProvider
{
    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
        parent::__construct($requestStack);
    }

    public function getContext(): Context
    {
        // No HTTP request at all: CLI / stdio transport, where the system context is expected.
        if ($this->requestStack->getMainRequest() === null) {
            return Context::createCLIContext();
        }

        $salesChannelContext = $this->getSalesChannelContext();

        if ($salesChannelContext !== null) {
            return $salesChannelContext->getContext();
        }

        throw new McpException(
            Response::HTTP_UNAUTHORIZED,
            PatchedMcpContextProvider::MISSING_AUTHENTICATION_CONTEXT_CODE,
            PatchedMcpContextProvider::MISSING_AUTHENTICATION_CONTEXT_MESSAGE,
        );
    }
}
