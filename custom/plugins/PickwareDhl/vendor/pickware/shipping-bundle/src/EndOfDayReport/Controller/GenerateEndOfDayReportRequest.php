<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\EndOfDayReport\Controller;

use DateTimeImmutable;
use Symfony\Component\Validator\Constraints as Assert;

class GenerateEndOfDayReportRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public readonly string $carrierTechnicalName,
        #[Assert\NotNull]
        public readonly DateTimeImmutable $fromDate,
        #[Assert\NotNull]
        public readonly DateTimeImmutable $toDate,
    ) {}
}
