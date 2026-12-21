<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\FeaturePermission;

use Pickware\AclBundle\FeaturePermission\FeatureCategory;
use Pickware\AclBundle\FeaturePermission\FeaturePermission;
use Pickware\AclBundle\FeaturePermission\FeaturePermissionsProvider;
use Pickware\DalBundle\Translation;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(name: FeaturePermissionsProvider::DI_CONTAINER_TAG)]
class PickwareShippingFeaturePermissionsProvider extends FeaturePermissionsProvider
{
    /**
     * Grants reading and changing the carrier configuration, which holds the carriers' credentials. Creating labels does
     * not need it, as the shipping config service reads the configuration in the system scope.
     */
    public const CONFIGURE_CARRIERS_PRIVILEGE = 'pickware_shipping_configure_carriers';

    private const CATEGORY_TECHNICAL_NAME = 'pickware_shipping';

    public function __construct()
    {
        parent::__construct([
            new FeatureCategory(
                technicalName: self::CATEGORY_TECHNICAL_NAME,
                translatedName: new Translation(
                    german: 'Pickware Versand',
                    english: 'Pickware Shipping',
                ),
                featurePermissions: [
                    new FeaturePermission(
                        technicalName: self::CONFIGURE_CARRIERS_PRIVILEGE,
                        translatedName: new Translation(
                            german: 'Versanddienstleister konfigurieren',
                            english: 'Configure carriers',
                        ),
                        privileges: [
                            'pickware_shipping_carrier:read',
                            'sales_channel:read',
                            'pickware_shipping_carrier_configuration:read',
                            'pickware_shipping_carrier_configuration:create',
                            'pickware_shipping_carrier_configuration:update',
                            'pickware_shipping_carrier_configuration:delete',
                        ],
                    ),
                ],
            ),
        ]);
    }
}
