<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ReturnTrackingCode\Backfill;

use Doctrine\DBAL\Connection;
use Pickware\ShippingBundle\ReturnTrackingCode\OrderReturnTrackingCodeSynchronizer;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

class OrderReturnTrackingCodeBackfillService
{
    // Each tick loads its orders with their shipments and tracking codes and rewrites their rows, and the ticks run serially.
    public const BATCH_SIZE = 1000;
    public const COMPLETE_CONFIG_KEY = 'PickwareShippingBundle.config.orderReturnTrackingCodeBackfillComplete';
    public const CURSOR_CONFIG_KEY = 'PickwareShippingBundle.config.orderReturnTrackingCodeBackfillCursor';

    public function __construct(
        private readonly Connection $connection,
        private readonly SystemConfigService $systemConfigService,
        private readonly OrderReturnTrackingCodeSynchronizer $orderReturnTrackingCodeSynchronizer,
        #[Autowire(service: 'messenger.default_bus')]
        private readonly MessageBusInterface $messageBus,
    ) {}

    public function isComplete(): bool
    {
        return (bool) $this->systemConfigService->get(self::COMPLETE_CONFIG_KEY);
    }

    #[AsMessageHandler]
    public function processNextChunk(OrderReturnTrackingCodeBackfillMessage $message): void
    {
        if ($this->isComplete()) {
            return;
        }

        $orderIds = $this->findOrderIdsAfter($this->systemConfigService->getString(self::CURSOR_CONFIG_KEY));
        $this->orderReturnTrackingCodeSynchronizer->synchronizeReturnTrackingCodesOfOrders($orderIds, Context::createDefaultContext());

        if (count($orderIds) < self::BATCH_SIZE) {
            $this->systemConfigService->set(self::CURSOR_CONFIG_KEY, null);
            $this->systemConfigService->set(self::COMPLETE_CONFIG_KEY, true);

            return;
        }

        $this->systemConfigService->set(self::CURSOR_CONFIG_KEY, $orderIds[array_key_last($orderIds)]);
        $this->messageBus->dispatch(new OrderReturnTrackingCodeBackfillMessage());
    }

    /**
     * @return list<string>
     */
    private function findOrderIdsAfter(string $cursor): array
    {
        $parameters = ['liveVersionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION)];
        $cursorCondition = '';
        if ($cursor !== '') {
            $cursorCondition = 'AND `id` > :cursor';
            $parameters['cursor'] = Uuid::fromHexToBytes($cursor);
        }

        $batchSize = self::BATCH_SIZE;

        return $this->connection->fetchFirstColumn(
            <<<SQL
                SELECT LOWER(HEX(`id`))
                FROM `order`
                WHERE `version_id` = :liveVersionId
                    {$cursorCondition}
                ORDER BY `id`
                LIMIT {$batchSize}
                SQL,
            $parameters,
        );
    }
}
