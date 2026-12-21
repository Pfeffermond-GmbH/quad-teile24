<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Config;

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\ErrorLinks\AdministrationPage;
use Pickware\ShippingBundle\ErrorLinks\ShippingErrorLinks;
use Symfony\Component\Validator\Constraints\NotBlank;

class ConfigException extends Exception implements JsonApiErrorSerializable
{
    private const ERROR_CODE_NAMESPACE = 'PICKWARE_SHIPPING__CONFIG__';
    public const ERROR_CODE_FIELD_MISSING = self::ERROR_CODE_NAMESPACE . 'FIELD_MISSING';
    public const ERROR_CODE_FIELD_INVALID_FORMATTED = self::ERROR_CODE_NAMESPACE . 'FIELD_INVALID_FORMATTED';

    private JsonApiError $jsonApiError;

    public function __construct(JsonApiError $jsonApiError)
    {
        $this->jsonApiError = $jsonApiError;
        parent::__construct($jsonApiError->getDetail());
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }

    public static function invalidFormattedField(string $configDomain, string $fieldName): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_FIELD_INVALID_FORMATTED,
            'title' => [
                'de' => 'Ungültiger Wert in der Konfiguration',
                'en' => 'Invalid configuration value',
            ],
            'detail' => [
                'de' => sprintf(
                    'Der Wert im Feld „%s“ in den Einstellungen des Versanddienstleisters hat ein ungültiges Format.',
                    $fieldName,
                ),
                'en' => sprintf(
                    'The value in the field "%s" in the carrier settings has an invalid format.',
                    $fieldName,
                ),
            ],
            'meta' => [
                'configDomain' => $configDomain,
                'field' => $fieldName,
            ],
        ]));
    }

    public static function invalidFormattedCarrierConfigurationField(
        string $configDomain,
        string $fieldName,
        TranslatedText $groupLabel,
        TranslatedText $fieldLabel,
        AdministrationPage $configurationPage,
    ): self {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_FIELD_INVALID_FORMATTED,
            'title' => [
                'de' => 'Ungültiger Wert in der Konfiguration',
                'en' => 'Invalid configuration value',
            ],
            'detail' => [
                'de' => sprintf(
                    'Der Wert im Feld „%s“ im Bereich „%s“ unter %s hat ein ungültiges Format.',
                    $fieldLabel->getGerman(),
                    $groupLabel->getGerman(),
                    $configurationPage->getLocation()->getGerman(),
                ),
                'en' => sprintf(
                    'The value in the field "%s" in the section "%s" in %s has an invalid format.',
                    $fieldLabel->getEnglish(),
                    $groupLabel->getEnglish(),
                    $configurationPage->getLocation()->getEnglish(),
                ),
            ],
            'meta' => [
                'configDomain' => $configDomain,
                'field' => $fieldName,
            ],
            'links' => ShippingErrorLinks::create(administrationPage: $configurationPage),
        ]));
    }

    public static function unknownCarrier(string $carrierTechnicalName): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_NAMESPACE . 'UNKNOWN_CARRIER',
            'title' => [
                'de' => 'Versanddienstleister nicht installiert',
                'en' => 'Carrier not installed',
            ],
            'detail' => [
                'de' => 'Dieser Versanddienstleister ist nicht installiert. Lade die Seite neu.',
                'en' => 'This carrier is not installed. Reload the page.',
            ],
            'meta' => ['carrierTechnicalName' => $carrierTechnicalName],
        ]));
    }

    public static function notCentrallyConfigured(string $carrierTechnicalName): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_NAMESPACE . 'NOT_CENTRALLY_CONFIGURED',
            'title' => [
                'de' => 'Versanddienstleister hier noch nicht einstellbar',
                'en' => 'Carrier not configurable here yet',
            ],
            'detail' => [
                'de' => 'Richte diesen Versanddienstleister auf seiner eigenen Einstellungsseite ein.',
                'en' => 'Set up this carrier on its own settings page.',
            ],
            'meta' => ['carrierTechnicalName' => $carrierTechnicalName],
        ]));
    }

    /**
     * @param list<string> $fieldNames
     */
    public static function unknownConfigurationFields(string $carrierTechnicalName, array $fieldNames): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_NAMESPACE . 'UNKNOWN_CONFIGURATION_FIELDS',
            'title' => [
                'de' => 'Unbekannte Felder in der Konfiguration',
                'en' => 'Unknown configuration fields',
            ],
            'detail' => [
                'de' => 'Die Einstellungen enthalten Felder, die der Versanddienstleister nicht kennt. Lade die Seite '
                    . 'neu und speichere erneut.',
                'en' => 'The settings contain fields that the carrier does not know. Reload the page and save again.',
            ],
            'meta' => [
                'carrierTechnicalName' => $carrierTechnicalName,
                'fieldNames' => $fieldNames,
            ],
        ]));
    }

    /**
     * Carries the code of Symfony's NotBlank constraint, so that the Administration shows its message at the fields.
     *
     * @param list<string> $fieldNames
     */
    public static function missingConfigurationValues(string $carrierTechnicalName, array $fieldNames): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => NotBlank::IS_BLANK_ERROR,
            'title' => [
                'de' => 'Pflichtfelder sind leer',
                'en' => 'Required fields are empty',
            ],
            'detail' => [
                'de' => 'Die markierten Pflichtfelder sind leer.',
                'en' => 'The highlighted required fields are empty.',
            ],
            'meta' => [
                'carrierTechnicalName' => $carrierTechnicalName,
                'fieldNames' => $fieldNames,
            ],
        ]));
    }

    public static function configurationActionNotSupported(string $carrierTechnicalName, string $actionName): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_NAMESPACE . 'CONFIGURATION_ACTION_NOT_SUPPORTED',
            'title' => [
                'de' => 'Aktion nicht verfügbar',
                'en' => 'Action not available',
            ],
            'detail' => [
                'de' => 'Der Versanddienstleister bietet diese Aktion nicht an. Lade die Seite neu.',
                'en' => 'The carrier does not offer this action. Reload the page.',
            ],
            'meta' => [
                'carrierTechnicalName' => $carrierTechnicalName,
                'actionName' => $actionName,
            ],
        ]));
    }

    /**
     * The Administration shows the detail at each of the fields.
     *
     * @param list<string> $fieldNames
     */
    public static function invalidConfigurationValues(string $carrierTechnicalName, array $fieldNames): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_NAMESPACE . 'INVALID_CONFIGURATION_VALUES',
            'title' => [
                'de' => 'Ungültige Werte in der Konfiguration',
                'en' => 'Invalid configuration values',
            ],
            'detail' => [
                'de' => 'Dieser Wert ist für das Feld ungültig.',
                'en' => 'This value is not valid for the field.',
            ],
            'meta' => [
                'carrierTechnicalName' => $carrierTechnicalName,
                'fieldNames' => $fieldNames,
            ],
        ]));
    }

    public static function missingConfigurationField(string $configDomain, string $fieldName): self
    {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_FIELD_MISSING,
            'title' => [
                'de' => 'Wert in der Konfiguration fehlt',
                'en' => 'Configuration value missing',
            ],
            'detail' => [
                'de' => sprintf(
                    'Im Feld „%s“ in den Einstellungen des Versanddienstleisters fehlt ein Wert.',
                    $fieldName,
                ),
                'en' => sprintf(
                    'The field "%s" in the carrier settings has no value.',
                    $fieldName,
                ),
            ],
            'meta' => [
                'configDomain' => $configDomain,
                'field' => $fieldName,
            ],
        ]));
    }

    public static function missingCarrierConfigurationField(
        string $configDomain,
        string $fieldName,
        TranslatedText $groupLabel,
        TranslatedText $fieldLabel,
        AdministrationPage $configurationPage,
    ): self {
        return new self(new LocalizableJsonApiError([
            'code' => self::ERROR_CODE_FIELD_MISSING,
            'title' => [
                'de' => 'Wert in der Konfiguration fehlt',
                'en' => 'Configuration value missing',
            ],
            'detail' => [
                'de' => sprintf(
                    'Fülle unter %s im Bereich „%s“ das Feld „%s“ aus.',
                    $configurationPage->getLocation()->getGerman(),
                    $groupLabel->getGerman(),
                    $fieldLabel->getGerman(),
                ),
                'en' => sprintf(
                    'Fill in "%s" in the section "%s" under %s.',
                    $fieldLabel->getEnglish(),
                    $groupLabel->getEnglish(),
                    $configurationPage->getLocation()->getEnglish(),
                ),
            ],
            'meta' => [
                'configDomain' => $configDomain,
                'field' => $fieldName,
            ],
            'links' => ShippingErrorLinks::create(administrationPage: $configurationPage),
        ]));
    }
}
