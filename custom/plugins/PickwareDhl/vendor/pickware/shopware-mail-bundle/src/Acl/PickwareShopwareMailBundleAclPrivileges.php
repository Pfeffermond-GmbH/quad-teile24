<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\Acl;

use Pickware\InstallationLibrary\AclRole\AclPrivilegeMapping;

class PickwareShopwareMailBundleAclPrivileges
{
    /**
     * @return list<AclPrivilegeMapping>
     */
    public static function getMappings(): array
    {
        return [
            new AclPrivilegeMapping('mail_templates.viewer', [
                'pickware_shopware_mail_template_mail_template:read',
                'pickware_shopware_mail_template_mail_template_translation:read',
            ]),
            new AclPrivilegeMapping('mail_templates.editor', [
                'pickware_shopware_mail_template_mail_template:read',
                'pickware_shopware_mail_template_mail_template:update',
                'pickware_shopware_mail_template_mail_template_translation:read',
                'pickware_shopware_mail_template_mail_template_translation:update',
            ]),
        ];
    }
}
