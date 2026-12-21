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
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\System\CustomField\CustomFieldTypes;

/**
 * The carrier-independent place for dangerous goods information on a product. Carriers add their own fields to it.
 */
class DangerousGoodsCustomFieldSet extends CustomFieldSet
{
    public const TECHNICAL_NAME = 'pickware_shipping_dangerous_goods';
    public const CUSTOM_FIELD_NAME_DANGEROUS_GOODS_UNIT_WEIGHT = 'pickware_shipping_dangerous_goods_unit_weight';
    public const CUSTOM_FIELD_NAME_DANGEROUS_GOODS_UN_NUMBER = 'pickware_shipping_dangerous_goods_un_number';

    public function __construct()
    {
        parent::__construct(
            self::TECHNICAL_NAME,
            [
                'label' => [
                    'de-DE' => 'Gefahrgut',
                    'en-GB' => 'Dangerous goods',
                ],
                'translated' => true,
            ],
            [ProductDefinition::ENTITY_NAME],
            [
                new CustomField(
                    self::CUSTOM_FIELD_NAME_DANGEROUS_GOODS_UN_NUMBER,
                    CustomFieldTypes::TEXT,
                    [
                        'type' => 'text',
                        'label' => [
                            'de-DE' => 'UN-Nummer',
                            'en-GB' => 'UN number',
                        ],
                        'helpText' => [
                            'de-DE' => 'Vierstellige UN-Nummer des Gefahrguts, z. B. 3481 für Lithium-Ionen-Akkus in ' .
                                'Geräten. Versanddienstleister, die UN-Nummern unterstützen, erhalten sie mit dem ' .
                                'Versandetikett.',
                            'en-GB' => 'Four-digit UN number of the dangerous goods, e.g. 3481 for lithium-ion batteries ' .
                                'in equipment. Carriers that support UN numbers receive it with the shipping label.',
                        ],
                        'placeholder' => [
                            'de-DE' => null,
                            'en-GB' => null,
                        ],
                        'componentName' => 'sw-field',
                        'customFieldType' => 'text',
                        'customFieldPosition' => 5,
                    ],
                ),
                new CustomField(
                    self::CUSTOM_FIELD_NAME_DANGEROUS_GOODS_UNIT_WEIGHT,
                    CustomFieldTypes::FLOAT,
                    [
                        'type' => 'number',
                        'label' => [
                            'de-DE' => 'Gefahrgutgewicht je Einheit (in kg)',
                            'en-GB' => 'Dangerous goods weight per unit (in kg)',
                        ],
                        'helpText' => [
                            'de-DE' => 'Gewicht des Gefahrguts in einer Einheit dieses Produkts, z. B. nur der Akku. Wenn ' .
                                'du das Feld freilässt, wird das Produktgewicht verwendet.',
                            'en-GB' => 'Weight of the dangerous goods in one unit of this product, e.g. only the ' .
                                'battery. If you leave this field blank, the product weight is used.',
                        ],
                        'placeholder' => [
                            'de-DE' => null,
                            'en-GB' => null,
                        ],
                        'numberType' => 'float',
                        'min' => 0,
                        'customFieldType' => 'number',
                        'customFieldPosition' => 10,
                    ],
                ),
            ],
        );
    }
}
