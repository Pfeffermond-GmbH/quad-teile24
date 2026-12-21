<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Config;

use Pickware\HttpUtils\JsonApi\JsonApiErrorLinks;
use Pickware\HttpUtils\JsonApi\JsonApiLinkObject;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\Config\ConfigException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DhlConfigException extends ConfigException
{
    public const ERROR_CODE_NAMESPACE = 'PICKWARE_DHL__SHIPPING__CONFIG__';
    public const ERROR_CODE_UNSUPPORTED_RETURN_RECEIVER = self::ERROR_CODE_NAMESPACE . 'UNSUPPORTED_RETURN_RECEIVER';

    public static function unsupportedReturnReceiver(TranslatedText $countryName): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_UNSUPPORTED_RETURN_RECEIVER,
            'title' => [
                'de' => 'Land für Retouren nicht unterstützt',
                'en' => 'Country not supported for returns',
            ],
            'detail' => [
                'de' => sprintf(
                    'DHL Retoure International unterstützt keine Retourenetiketten aus dem Land %s.',
                    $countryName->getGerman(),
                ),
                'en' => sprintf(
                    'DHL Retoure International does not support return labels from the country %s.',
                    $countryName->getEnglish(),
                ),
            ],
            'links' => [
                'de' => new JsonApiErrorLinks(
                    type: new JsonApiLinkObject(
                        href: 'https://www.dhl.de/de/geschaeftskunden/paket/leistungen-und-services/internationaler-versand/retoure-international.html',
                        title: 'Weitere Informationen zu DHL Retoure International',
                        hreflang: 'de-DE',
                    ),
                ),
                'en' => new JsonApiErrorLinks(
                    type: new JsonApiLinkObject(
                        href: 'https://www.dhl.de/en/geschaeftskunden/paket/leistungen-und-services/internationaler-versand/retoure-international.html',
                        title: 'More information about DHL Retoure International',
                        hreflang: 'en-GB',
                    ),
                ),
            ],
            'meta' => [
                'configDomain' => self::ERROR_CODE_NAMESPACE,
            ],
        ]));
    }

    public static function unknownReturnShipmentSenderCountry(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Land der Absenderadresse unbekannt',
                'en' => 'Unknown country of the sender address',
            ],
            'detail' => [
                'de' => 'Die Absenderadresse der Retoure hat kein gültiges Land.',
                'en' => 'The sender address of the return has no valid country.',
            ],
            'meta' => [
                'configDomain' => self::ERROR_CODE_NAMESPACE,
            ],
        ]));
    }
}
