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
use Mcp\Event\ResponseEvent;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\Request\InitializeRequest;
use Mcp\Schema\Result\InitializeResult;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Replaces static instructions in the MCP initialize response with dynamic instructions
 * computed at request time.
 *
 * The MCP SDK's built-in InitializeHandler only supports static instructions set at container
 * build time. This listener intercepts the ResponseEvent for initialize requests and replaces
 * the response with one containing dynamically generated instructions from the InstructionsProvider.
 *
 * It runs on the global event dispatcher shared with Shopware Core's MCP server, so it inspects the
 * response's server info and only acts on Pickware's own server.
 */
#[AsEventListener(event: ResponseEvent::class)]
class DynamicInitializeSubscriber
{
    // Wire contract with the Pickware AI worker, which reads the shop system from this key
    public const SHOP_SYSTEM_META_KEY = 'pickware.com/shopSystem';

    // Wire contract with the Pickware AI worker, which fills tables into inbox messages only for a shop that renders them
    public const REFERENCED_TABLES_META_KEY = 'pickware.com/referencedTables';

    /**
     * @param iterable<McpShopSystemProviderInterface> $shopSystemProviders
     */
    public function __construct(
        private readonly InstructionsProvider $instructionsProvider,
        private readonly ShopwareContextResolver $shopwareContextResolver,
        #[TaggedIterator(McpShopSystemProvider::TAG_NAME)]
        private readonly iterable $shopSystemProviders = [],
    ) {}

    public function __invoke(ResponseEvent $event): void
    {
        if (!($event->getRequest() instanceof InitializeRequest)) {
            return;
        }

        $originalResult = $event->getResponse()->result;
        if (!($originalResult instanceof InitializeResult)) {
            return;
        }

        if ($originalResult->serverInfo->name !== McpServerFactory::SERVER_NAME) {
            return;
        }

        $shopSystem = $this->getShopSystem();
        $event->setResponse(new Response(
            $event->getResponse()->id,
            new InitializeResult(
                $originalResult->capabilities,
                $originalResult->serverInfo,
                $this->instructionsProvider->getInstructions($this->shopwareContextResolver->getContext()),
                [
                    ...($originalResult->meta ?? []),
                    self::SHOP_SYSTEM_META_KEY => $shopSystem->value,
                    // Tells the worker this Administration renders a `pw-ai-table` fence; an older one sends nothing.
                    self::REFERENCED_TABLES_META_KEY => true,
                ],
                $originalResult->protocolVersion,
            ),
        ));
    }

    private function getShopSystem(): McpShopSystem
    {
        $shopSystemProviders = iterator_to_array($this->shopSystemProviders, preserve_keys: false);
        if (count($shopSystemProviders) > 1) {
            throw new LogicException(sprintf(
                'Only one MCP shop system provider may be registered, but found: %s.',
                implode(', ', array_map(get_class(...), $shopSystemProviders)),
            ));
        }
        if (count($shopSystemProviders) === 0) {
            return McpShopSystem::Shopware6;
        }

        return $shopSystemProviders[0]->getShopSystem();
    }
}
