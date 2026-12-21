<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Acl;

use Pickware\InstallationLibrary\AclRole\AclPrivilegeMapping;

class EndOfDayReportAclPrivileges
{
    /**
     * @return list<AclPrivilegeMapping>
     */
    public static function getMappings(): array
    {
        return [
            new AclPrivilegeMapping('order.viewer', [
                'pickware_shipping_end_of_day_report:read',
                'pickware_shipping_end_of_day_report_document:read',
            ]),
            new AclPrivilegeMapping('order.creator', [
                'pickware_shipping_end_of_day_report:create',
                'pickware_shipping_end_of_day_report_document:create',
            ]),
        ];
    }
}
