<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\AddressVerification;

use Pickware\PhpStandardLibrary\Collection\ImmutableCollection;
use Pickware\PickwareDhl\Installation\DhlCarrier;
use Pickware\ShippingBundle\AddressCheck\Model\AddressCheckFinding;
use Pickware\ShippingBundle\AddressCheck\Model\AddressCheckFindingField;
use Pickware\ShippingBundle\AddressCheck\Model\AddressCheckFindingSeverity;
use stdClass;

/**
 * DHL reports a schema violation with the consignee field as property ("consignee.addressHouse"), but a check of the
 * address itself only with "consignee", so the field then comes from the German message text.
 */
class DhlAddressValidationMessageMapper
{
    private const CONSIGNEE_PROPERTY = 'consignee';
    private const CONSIGNEE_PROPERTY_FIELDS = [
        'addressHouse' => AddressCheckFindingField::HouseNumber,
        'addressStreet' => AddressCheckFindingField::Street,
        'postalCode' => AddressCheckFindingField::ZipCode,
        'city' => AddressCheckFindingField::City,
        'country' => AddressCheckFindingField::Country,
        'postNumber' => AddressCheckFindingField::Packstation,
        'lockerID' => AddressCheckFindingField::Packstation,
        'retailID' => AddressCheckFindingField::Packstation,
    ];
    private const SUGGESTED_ZIP_CODE_PATTERN = "/ermittelt '([^']+)'/u";
    private const FIELD_PATTERNS = [
        [
            '/hausnummer/iu',
            AddressCheckFindingField::HouseNumber,
        ],
        [
            '/postnummer|packstation|filiale/iu',
            AddressCheckFindingField::Packstation,
        ],
        [
            '/straße/iu',
            AddressCheckFindingField::Street,
        ],
        [
            '/postleitzahl|\\bplz\\b/iu',
            AddressCheckFindingField::ZipCode,
        ],
        [
            '/stadtteil|\\bort\\b/iu',
            AddressCheckFindingField::City,
        ],
    ];

    /**
     * @return ImmutableCollection<AddressCheckFinding>
     */
    public function mapValidationResponseToFindings(stdClass $responseBody): ImmutableCollection
    {
        $findings = [];
        foreach ($responseBody->items ?? [] as $item) {
            $itemFindings = [];
            foreach ($item->validationMessages ?? [] as $validationMessage) {
                if (!$this->isConsigneeMessage($validationMessage)) {
                    continue;
                }
                $itemFindings[] = $this->mapValidationMessageToFinding($validationMessage);
            }
            $specificItemFindings = array_filter(
                $itemFindings,
                fn(AddressCheckFinding $finding) => $finding->getField() !== AddressCheckFindingField::Address,
            );
            array_push($findings, ...($specificItemFindings !== [] ? $specificItemFindings : $itemFindings));
        }

        return ImmutableCollection::create($findings);
    }

    public function isReceiverAddressError(stdClass $validationMessage): bool
    {
        return $this->isConsigneeMessage($validationMessage) && ($validationMessage->validationState ?? null) === 'Error';
    }

    private function isConsigneeMessage(stdClass $validationMessage): bool
    {
        $property = (string) ($validationMessage->property ?? '');

        return $property === self::CONSIGNEE_PROPERTY || str_starts_with($property, self::CONSIGNEE_PROPERTY . '.');
    }

    private function mapValidationMessageToFinding(stdClass $validationMessage): AddressCheckFinding
    {
        $message = (string) ($validationMessage->validationMessage ?? '');
        $consigneeField = mb_substr((string) $validationMessage->property, mb_strlen(self::CONSIGNEE_PROPERTY) + 1);
        $field = self::CONSIGNEE_PROPERTY_FIELDS[$consigneeField] ?? $this->findFieldInMessage($message);
        $suggestion = null;
        if ($field === AddressCheckFindingField::ZipCode && preg_match(self::SUGGESTED_ZIP_CODE_PATTERN, $message, $matches) === 1) {
            $suggestion = $matches[1];
        }

        return new AddressCheckFinding(
            field: $field,
            code: 'dhl_' . $field->value,
            message: $message,
            severity: ($validationMessage->validationState ?? null) === 'Error' ? AddressCheckFindingSeverity::Error : AddressCheckFindingSeverity::Warning,
            source: DhlCarrier::TECHNICAL_NAME,
            suggestion: $suggestion,
        );
    }

    private function findFieldInMessage(string $message): AddressCheckFindingField
    {
        foreach (self::FIELD_PATTERNS as [$pattern, $field]) {
            if (preg_match($pattern, $message) === 1) {
                return $field;
            }
        }

        return AddressCheckFindingField::Address;
    }
}
