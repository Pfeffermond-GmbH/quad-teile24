<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Acl;

use Pickware\AclBundle\FeaturePermission\FeatureCategory;
use Pickware\AclBundle\FeaturePermission\FeaturePermission;
use Pickware\AclBundle\FeaturePermission\FeaturePermissionsProvider;
use Pickware\DalBundle\Translation;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(name: FeaturePermissionsProvider::DI_CONTAINER_TAG)]
class PickwareOAuthFeaturePermissionsProvider extends FeaturePermissionsProvider
{
    private const CLIENT_PRIVILEGES = [
        'pickware_oauth_client:read',
        'pickware_oauth_client:write',
    ];
    private const MY_AUTHORIZATION_PRIVILEGES = [
        'pickware_oauth_user_authorizations:read',
        'pickware_oauth_user_authorizations:write',
    ];

    public function __construct()
    {
        parent::__construct([
            new FeatureCategory(
                technicalName: 'pickware_oauth',
                translatedName: new Translation(
                    german: 'Pickware OAuth',
                    english: 'Pickware OAuth',
                ),
                featurePermissions: [
                    new FeaturePermission(
                        technicalName: 'pickware_oauth_manage_clients',
                        translatedName: new Translation(
                            german: 'OAuth-Clients verwalten',
                            english: 'Manage OAuth clients',
                        ),
                        privileges: self::CLIENT_PRIVILEGES,
                    ),
                    new FeaturePermission(
                        technicalName: 'pickware_oauth_manage_user_authorizations',
                        translatedName: new Translation(
                            german: 'Eigene OAuth-Autorisierungen verwalten',
                            english: 'Manage own OAuth authorizations',
                        ),
                        privileges: self::MY_AUTHORIZATION_PRIVILEGES,
                    ),
                ],
            ),
        ]);
    }
}
