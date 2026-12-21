<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\EndOfDayReport;

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\ShippingBundle\Config\ConfigException;
use Throwable;

class EndOfDayReportException extends Exception implements JsonApiErrorSerializable
{
    private JsonApiError $jsonApiError;

    public function __construct(JsonApiError $jsonApiError, ?Throwable $previous = null)
    {
        $this->jsonApiError = $jsonApiError;
        parent::__construct($this->jsonApiError->getDetail(), 0, $previous);
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }

    public static function carrierNotCapable(string $carrierTechnicalName): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Versanddienstleister unterstützt keinen Tagesabschluss',
                'en' => 'Carrier does not support end-of-day reports',
            ],
            'detail' => [
                'de' => 'Dieser Versanddienstleister unterstützt keine Tagesabschlüsse.',
                'en' => 'This carrier does not support end-of-day reports.',
            ],
            'meta' => ['carrierTechnicalName' => $carrierTechnicalName],
        ]));
    }

    public static function invalidDateRange(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Ungültiger Zeitraum',
                'en' => 'Invalid date range',
            ],
            'detail' => [
                'de' => 'Das Datum im Feld „Bis“ liegt vor dem Datum im Feld „Von“.',
                'en' => 'The date in the field "To" is before the date in the field "From".',
            ],
        ]));
    }

    /**
     * Passes on the detail and the links of the configuration error, which names the missing value and its page.
     */
    public static function carrierCredentialsMissing(string $carrierTechnicalName, ConfigException $previous): self
    {
        $configurationError = LocalizableJsonApiError::createFromJsonApiError($previous->serializeToJsonApiError());

        return new self(
            new LocalizableJsonApiError([
                'title' => [
                    'de' => 'Zugangsdaten fehlen',
                    'en' => 'Credentials missing',
                ],
                'detail' => [
                    'de' => sprintf(
                        'Der Tagesabschluss nutzt die Zugangsdaten für „Alle Verkaufskanäle“. %s',
                        $configurationError->getLocalizedDetail('de'),
                    ),
                    'en' => sprintf(
                        'The end-of-day report uses the credentials for "All sales channels". %s',
                        $configurationError->getLocalizedDetail('en'),
                    ),
                ],
                'meta' => ['carrierTechnicalName' => $carrierTechnicalName],
                'links' => $configurationError->getMeta()[LocalizableJsonApiError::META_PROPERTY_NAME]['links'] ?? null,
            ]),
            $previous,
        );
    }
}
