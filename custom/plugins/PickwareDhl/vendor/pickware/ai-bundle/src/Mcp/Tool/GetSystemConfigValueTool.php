<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\AiBundle\Mcp\SystemConfig\McpSystemConfigReadAccess;
use Pickware\DalBundle\EntityManager;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[McpToolNotDeferred]
#[McpTool(
    name: 'get_system_config_value',
    title: 'Get system config value',
    description: 'Reads one value of the system configuration, which holds the shop settings and plugin configurations, by its full key. Only keys named by a guidance are readable; any other key is rejected. A `null` value means the key is not configured. With a sales channel ID, the value configured for that sales channel is returned, falling back to the global value.',
    annotations: new ToolAnnotations(
        title: 'Get system config value',
        readOnlyHint: true,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
class GetSystemConfigValueTool
{
    /**
     * @param iterable<McpSystemConfigReadAccess> $systemConfigReadAccesses
     */
    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly EntityManager $entityManager,
        private readonly ShopwareContextResolver $contextResolver,
        #[AutowireIterator(McpSystemConfigReadAccess::DI_CONTAINER_TAG)]
        private readonly iterable $systemConfigReadAccesses,
    ) {}

    /**
     * @return array{key: string, salesChannelId: ?string, value: mixed}
     */
    public function __invoke(
        #[Schema(description: 'The full key of the configuration value, including its domain.', minLength: 1)]
        string $key,
        #[Schema(description: 'Optional ID of a sales channel whose value to read instead of the global value.')]
        ?string $salesChannelId = null,
    ): array {
        if (!$this->isReadable($key)) {
            throw new ToolCallException(sprintf('The system config value "%s" is not readable through this tool.', $key));
        }
        if ($salesChannelId !== null && !Uuid::isValid($salesChannelId)) {
            throw new ToolCallException(sprintf('The sales channel ID "%s" is not a valid ID.', $salesChannelId));
        }
        // The system config falls back to the global value for an unknown sales channel instead of failing
        if ($salesChannelId !== null && !$this->salesChannelExists($salesChannelId)) {
            throw new ToolCallException(sprintf('No sales channel with the ID "%s" exists.', $salesChannelId));
        }

        return [
            'key' => $key,
            'salesChannelId' => $salesChannelId,
            'value' => $this->systemConfigService->get($key, $salesChannelId),
        ];
    }

    private function salesChannelExists(string $salesChannelId): bool
    {
        return $this->entityManager->findByPrimaryKey(
            SalesChannelDefinition::class,
            $salesChannelId,
            $this->contextResolver->getContext(),
        ) !== null;
    }

    private function isReadable(string $key): bool
    {
        foreach ($this->systemConfigReadAccesses as $systemConfigReadAccess) {
            if ($systemConfigReadAccess->isReadable($key)) {
                return true;
            }
        }

        return false;
    }
}
