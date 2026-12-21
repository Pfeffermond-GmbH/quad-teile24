<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ParcelHydration;

use Pickware\InstallationLibrary\CustomFieldSet\CustomField;
use Pickware\InstallationLibrary\CustomFieldSet\CustomFieldSet;
use Shopware\Core\Content\Product\Aggregate\ProductManufacturer\ProductManufacturerDefinition;
use Shopware\Core\System\CustomField\CustomFieldTypes;

class CustomsInformationManufacturerCustomFieldSet extends CustomFieldSet
{
    public const TECHNICAL_NAME = 'pickware_shipping_customs_information_manufacturer';
    public const CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_MID_CODE = 'pickware_shipping_customs_information_mid_code';

    public function __construct()
    {
        parent::__construct(
            technicalName: self::TECHNICAL_NAME,
            config: [
                'label' => [
                    'de-DE' => 'Zollinformationen',
                    'en-GB' => 'Customs information',
                ],
                'translated' => true,
            ],
            relations: [ProductManufacturerDefinition::ENTITY_NAME],
            fields: [
                new CustomField(
                    self::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_MID_CODE,
                    CustomFieldTypes::TEXT,
                    [
                        'type' => 'text',
                        'label' => [
                            'de-DE' => 'MID-Code',
                            'en-GB' => 'MID code',
                        ],
                        'helpText' => [
                            'de-DE' => 'Dieses Feld wird aktuell nur von Sendcloud genutzt.',
                            'en-GB' => 'This field is currently only used by Sendcloud.',
                        ],
                        'placeholder' => [
                            'de-DE' => null,
                            'en-GB' => null,
                        ],
                        'componentName' => 'sw-field',
                        'customFieldType' => 'text',
                        'customFieldPosition' => 1,
                    ],
                ),
            ],
        );
    }
}
