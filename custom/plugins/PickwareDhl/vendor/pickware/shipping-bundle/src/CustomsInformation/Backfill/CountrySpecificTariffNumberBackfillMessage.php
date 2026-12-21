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

use Shopware\Core\Framework\MessageQueue\AsyncMessageInterface;

/**
 * Drives one tick of the country-specific tariff number backfill and carries the walk state itself: the handler
 * processes one chunk after $afterProductId and re-enqueues the message with the advanced state until the walk and the
 * subsequent gap fill are done. Keeping the state in the message instead of the system config avoids a config write
 * (and the config cache invalidation it causes) on every tick; only the completion flag is persisted. A lost chain is
 * healed by dispatching a fresh message, which restarts the walk from the beginning - the INSERT IGNORE chunks make
 * that idempotent.
 */
class CountrySpecificTariffNumberBackfillMessage implements AsyncMessageInterface
{
    public function __construct(
        public readonly ?string $afterProductId = null,
        public readonly bool $walkDone = false,
    ) {}
}
