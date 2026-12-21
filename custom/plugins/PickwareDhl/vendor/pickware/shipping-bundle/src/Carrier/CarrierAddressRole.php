<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier;

use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;

enum CarrierAddressRole
{
    case Delivery;
    case Sender;
    case Importer;

    public function getLabel(): TranslatedText
    {
        return match ($this) {
            self::Delivery => new TranslatedText(german: 'Lieferadresse', english: 'delivery address'),
            self::Sender => new TranslatedText(german: 'Absenderadresse', english: 'sender address'),
            self::Importer => new TranslatedText(german: 'Importeur-Adresse', english: 'importer address'),
        };
    }
}
