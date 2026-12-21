<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment;

use InvalidArgumentException;
use JsonSerializable;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class ShipmentsOperationResult implements JsonSerializable
{
    private bool $successful;
    private string $description;
    private ?TranslatedText $translatedDescription = null;

    /**
     * @var JsonApiError[]|null
     */
    private ?array $errors;

    /**
     * @var string[]
     */
    private array $processedShipmentIds;

    /**
     * @var list<JsonApiError>
     */
    private array $warnings = [];

    /**
     * @var list<ShipmentsOperationFailureReason>
     */
    private array $failureReasons = [];

    private function __construct() {}

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $serialized = [
            'successful' => $this->successful,
            'description' => $this->description,
            // This property is deprecated and exists only for backwards compatibility as long as the method
            // getErrorMessages exists.
            'errorMessages' => $this->getErrorMessages(),
            'errors' => $this->errors,
            'processedShipmentIds' => $this->processedShipmentIds,
        ];
        // Released carrier tests compare the whole payload, so a result without warnings or translated description
        // keeps its former shape.
        if (count($this->warnings) > 0) {
            $serialized['warnings'] = $this->warnings;
        }
        if ($this->translatedDescription !== null) {
            $serialized['translatedDescription'] = $this->translatedDescription;
        }

        return $serialized;
    }

    /**
     * @param string[] $processesShipmentIds
     */
    public static function createSuccessfulOperationResult(
        array $processesShipmentIds,
        string|TranslatedText $description,
    ): self {
        $self = new self();
        $self->successful = true;
        $self->processedShipmentIds = $processesShipmentIds;
        $self->errors = null;
        $self->setDescription($description);

        return $self;
    }

    /**
     * @param string[] $processesShipmentIds
     * @param list<JsonApiError> $warnings
     */
    public static function createSuccessfulOperationResultWithWarnings(
        array $processesShipmentIds,
        string|TranslatedText $description,
        array $warnings,
    ): self {
        $self = self::createSuccessfulOperationResult($processesShipmentIds, $description);
        $self->warnings = $warnings;

        return $self;
    }

    /**
     * Use this when you want to mark a shipment as "processed" without actually processing it.
     *
     * Example: The request is to cancel the shipment but the shipment is cancelled already.
     *
     * @param string[] $processesShipmentIds
     */
    public static function createNoOperationResult(array $processesShipmentIds): self
    {
        return self::createSuccessfulOperationResult(
            $processesShipmentIds,
            new TranslatedText(german: 'Keine Aktion nötig', english: 'No operation'),
        );
    }

    /**
     * Like {@see self::createFailedOperationResult()} but attributes each error to the source that produced it
     * (a carrier or the external shipping integration):
     *  - the machine-readable source ($sourceTechnicalName, the carrier technical name) is stored under
     *    `meta.source` so clients can render the source without parsing the detail text,
     *  - an error without a German detail, typically the source's own message, is quoted after the name of the
     *    source: $sourceLabel is the carrier's name, as a TranslatedText when the German name needs an article in the
     *    dative (e.g. `der Deutschen Post` / `Deutsche Post`),
     *  - an error with a German detail is our own sentence, which names the source where it matters, and stays as
     *    it is.
     *
     * @param string[] $processesShipmentIds
     * @param JsonApiError[] $errors
     * @param list<ShipmentsOperationFailureReason> $failureReasons
     */
    public static function createFailedOperationResultFromSource(
        array $processesShipmentIds,
        string|TranslatedText $description,
        string|TranslatedText $sourceLabel,
        string $sourceTechnicalName,
        array $errors,
        array $failureReasons = [],
    ): self {
        if (is_string($sourceLabel)) {
            $sourceLabel = new TranslatedText(german: $sourceLabel, english: $sourceLabel);
        }
        $errorsFromSource = array_map(
            static function(JsonApiError $error) use ($sourceLabel, $sourceTechnicalName): JsonApiError {
                $errorFromSource = clone $error;
                $meta = [
                    ...$error->getMeta() ?? [],
                    'source' => $sourceTechnicalName,
                ];
                if (!is_string($meta[LocalizableJsonApiError::META_PROPERTY_NAME]['detail']['de'] ?? null)) {
                    $attributedDetail = self::attributeDetailToSource($error->getDetail(), $sourceLabel);
                    $errorFromSource->setDetail($attributedDetail->getEnglish());
                    $meta[LocalizableJsonApiError::META_PROPERTY_NAME]['detail'] = [
                        'de' => $attributedDetail->getGerman(),
                        'en' => $attributedDetail->getEnglish(),
                    ];
                }
                $errorFromSource->setMeta($meta);

                return $errorFromSource;
            },
            $errors,
        );

        return self::createFailedOperationResult(
            $processesShipmentIds,
            $description,
            $errorsFromSource,
            failureReasons: $failureReasons,
        );
    }

    /**
     * @param string[] $processesShipmentIds
     * @param JsonApiError[]|string[]|null $errors passing strings is deprecated, pass JsonApiError objects instead
     * @param string[]|null $errorMessages deprecated, will be removed in 3.0.0, use $errors instead
     * @param list<ShipmentsOperationFailureReason> $failureReasons
     */
    public static function createFailedOperationResult(
        array $processesShipmentIds,
        string|TranslatedText $description,
        ?array $errors = null,
        ?array $errorMessages = null,
        array $failureReasons = [],
    ): self {
        $self = new self();
        $self->successful = false;
        $self->processedShipmentIds = $processesShipmentIds;
        $self->setDescription($description);
        $self->failureReasons = array_values(array_unique($failureReasons, SORT_REGULAR));
        if ($errorMessages !== null && $errors !== null) {
            throw new InvalidArgumentException('You must not provide both $errors and $errorMessages.');
        }
        if ($errorMessages !== null) {
            // Legacy call of type:
            // createFailedOperationResult(
            //     processesShipmentIds: [],
            //     description: '',
            //     errorMessages: [],
            // );

            trigger_error(
                'The $errorMessages parameter is deprecated. Use $errors instead.',
                E_USER_DEPRECATED,
            );
            $errors = array_map(
                fn(string $errorMessage) => new JsonApiError(['detail' => $errorMessage]),
                $errorMessages,
            );
        }
        if (is_string($errors[0] ?? null)) {
            // Legacy call of type:
            // createFailedOperationResult(
            //     [],
            //     '',
            //     [],
            // );
            trigger_error(
                'Passing error messages as strings is deprecated. Pass an array of JsonApiError objects instead.',
                E_USER_DEPRECATED,
            );
        }
        if ($errors === null) {
            throw new InvalidArgumentException('You must provide $errors.');
        }
        $self->errors = array_map(
            fn(JsonApiError|string $error) => is_string($error) ? new JsonApiError(['detail' => $error]) : $error,
            $errors,
        );

        return $self;
    }

    public function isSuccessful(): bool
    {
        return $this->successful;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getTranslatedDescription(): ?TranslatedText
    {
        return $this->translatedDescription;
    }

    /**
     * @return string[]|null
     * @deprecated tag:next-major Will be removed. Use getErrors instead
     */
    public function getErrorMessages(): ?array
    {
        if ($this->errors === null) {
            return null;
        }

        return array_map(fn(JsonApiError $error) => $error->getDetail(), $this->errors);
    }

    /**
     * @return JsonApiError[]|null
     */
    public function getErrors(): ?array
    {
        return $this->errors;
    }

    /**
     * @return list<JsonApiError>
     */
    public function getWarnings(): array
    {
        return $this->warnings;
    }

    /**
     * @return string[]
     */
    public function getProcessedShipmentIds(): array
    {
        return $this->processedShipmentIds;
    }

    /**
     * @return list<ShipmentsOperationFailureReason>
     */
    public function getFailureReasons(): array
    {
        return $this->failureReasons;
    }

    /**
     * @param string[] $processedShipmentIds
     */
    public function createCopyForProcessedShipmentIds(array $processedShipmentIds): self
    {
        $copy = clone $this;
        $copy->processedShipmentIds = $processedShipmentIds;

        return $copy;
    }

    private function setDescription(string|TranslatedText $description): void
    {
        if ($description instanceof TranslatedText) {
            $this->description = $description->getEnglish();
            $this->translatedDescription = $description;
        } else {
            $this->description = $description;
        }
    }

    private static function attributeDetailToSource(?string $detail, TranslatedText $sourceLabel): TranslatedText
    {
        if ($detail === null || $detail === '') {
            return new TranslatedText(
                german: sprintf('Fehlermeldung von %s ohne weitere Angaben.', $sourceLabel->getGerman()),
                english: sprintf('Error message from %s without further details.', $sourceLabel->getEnglish()),
            );
        }

        return new TranslatedText(
            german: sprintf('Meldung von %s: \'%s\'', $sourceLabel->getGerman(), $detail),
            english: sprintf('Message from %s: \'%s\'', $sourceLabel->getEnglish(), $detail),
        );
    }
}
