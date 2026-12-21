<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api;

use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DhlShipmentWarning
{
    public static function postNumberNotRecognized(string $addressAddition): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'de' => 'Postnummer nicht erkannt',
                'en' => 'Post number not recognized',
            ],
            'detail' => [
                'de' => sprintf(
                    'Der Adresszusatz \'%s\' der Lieferadresse enthält keine eindeutige Postnummer mit 6 bis 10 Ziffern. Das Etikett wurde ohne Postnummer erstellt.',
                    $addressAddition,
                ),
                'en' => sprintf(
                    'The address addition \'%s\' of the delivery address contains no unique post number with 6 to 10 digits. The label was created without a post number.',
                    $addressAddition,
                ),
            ],
            'meta' => [
                'addressAddition' => $addressAddition,
            ],
        ]);
    }
}
