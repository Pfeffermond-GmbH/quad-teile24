<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Installation\Steps;

use Doctrine\DBAL\Connection;
use Pickware\ShippingBundle\ReturnTrackingCode\Backfill\OrderReturnTrackingCodeBackfillMessage;
use Pickware\ShippingBundle\ReturnTrackingCode\Backfill\OrderReturnTrackingCodeBackfillService;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Starts the order return tracking code backfill once. The completion config is also the started marker: null means
 * never started, false means Messenger owns a running dispatch chain, true means completed.
 */
class TriggerOrderReturnTrackingCodeBackfillInstallationStep
{
    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly Connection $connection,
        private readonly MessageBusInterface $messageBus,
    ) {}

    public function execute(): void
    {
        if ($this->systemConfigService->get(OrderReturnTrackingCodeBackfillService::COMPLETE_CONFIG_KEY) !== null) {
            return;
        }

        if ($this->connection->fetchOne('SELECT 1 FROM `order` LIMIT 1') === false) {
            $this->systemConfigService->set(OrderReturnTrackingCodeBackfillService::COMPLETE_CONFIG_KEY, true);

            return;
        }

        $this->systemConfigService->set(OrderReturnTrackingCodeBackfillService::COMPLETE_CONFIG_KEY, false);
        $this->messageBus->dispatch(new OrderReturnTrackingCodeBackfillMessage());
    }
}
