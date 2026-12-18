<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA68828p725f2w;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\AbstractSecurityFix;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Hardens the Model Context Protocol (MCP) HTTP surface so tools and resources cannot execute with an
 * implicit system context on unauthenticated HTTP requests.
 *
 * - Empties or disables `mcp.server.route_loader` so `symfony/mcp-bundle` does not expose unauthenticated
 *   HTTP routes alongside Shopware's own authenticated `/api/_mcp` and `/store-api/_mcp` endpoints,
 * - fails closed in `McpContextProvider` (requiring an `AdminApiSource` context on HTTP requests) and
 *   `StoreApiMcpContextProvider` (requiring a resolved `SalesChannelContext` on HTTP requests),
 * - routes the DAL-backed MCP resources (`SalesChannelListResource`, `CurrencyListResource`,
 *   `LanguageListResource`, `StateMachineResource`) through `McpContextProvider` instead of
 *   `Context::createDefaultContext()`.
 */
#[Package('framework')]
class McpAuthenticationContextFix extends AbstractSecurityFix
{
    public static function getTicket(): string
    {
        return 'GHSA-6882-8p72-5f2w';
    }

    public static function getLowestAffectedShopwareVersion(): string
    {
        return '6.7.11.0';
    }

    public static function getShopwareVersionWhereThisIssueWasFixed(): string
    {
        return '6.7.17.1';
    }

    public static function buildContainer(ContainerBuilder $container): void
    {
        // Added as a compiler pass because `mcp.server.route_loader` is registered when McpBundle loads its
        // extension, which runs after bundle build() methods.
        $container->addCompilerPass(new McpAuthenticationContextCompilerPass());
    }
}
