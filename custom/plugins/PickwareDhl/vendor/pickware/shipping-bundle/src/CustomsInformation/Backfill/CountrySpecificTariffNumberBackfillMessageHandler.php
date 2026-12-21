<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation\Backfill;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Processes one backfill chunk per message and re-enqueues itself with the advanced walk state. The ticks run
 * serially - exactly one message is in flight at a time - so the backfill advances steadily without flooding the
 * queue. Marks the backfill complete once a gap-fill tick finds nothing left to fill.
 */
#[AsMessageHandler]
class CountrySpecificTariffNumberBackfillMessageHandler
{
    public function __construct(
        private readonly CountrySpecificTariffNumberBackfillService $backfillService,
        #[Autowire(service: 'messenger.default_bus')]
        private readonly MessageBusInterface $messageBus,
    ) {}

    public function __invoke(CountrySpecificTariffNumberBackfillMessage $message): void
    {
        if ($this->backfillService->isComplete()) {
            return;
        }

        if (!$message->walkDone) {
            $result = $this->backfillService->backfillNextChunk($message->afterProductId);
            $this->messageBus->dispatch(new CountrySpecificTariffNumberBackfillMessage(
                afterProductId: $result->lastProductId,
                walkDone: $result->lastProductId === null,
            ));

            return;
        }

        if ($this->backfillService->fillNextGapChunk() > 0) {
            $this->messageBus->dispatch(new CountrySpecificTariffNumberBackfillMessage(walkDone: true));

            return;
        }

        $this->backfillService->markComplete();
    }
}
