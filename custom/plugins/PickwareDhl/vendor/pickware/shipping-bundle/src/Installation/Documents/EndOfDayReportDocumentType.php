<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Installation\Documents;

use Pickware\DalBundle\Translation;
use Pickware\DocumentBundle\Installation\DocumentType;

class EndOfDayReportDocumentType extends DocumentType
{
    public const TECHNICAL_NAME = 'pickware_shipping_end_of_day_report';

    public function __construct()
    {
        parent::__construct(
            self::TECHNICAL_NAME,
            descriptionSingular: new Translation(german: 'Tagesabschluss', english: 'End-of-day report'),
            descriptionPlural: new Translation(german: 'Tagesabschlüsse', english: 'End-of-day reports'),
        );
    }
}
