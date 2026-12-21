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

use Shopware\Core\Framework\MessageQueue\AsyncMessageInterface;

/**
 * Drives one tick of the order return tracking code backfill. The cursor and the completion flag live in the system
 * config, so a lost or duplicated message loses nothing.
 */
class OrderReturnTrackingCodeBackfillMessage implements AsyncMessageInterface {}
