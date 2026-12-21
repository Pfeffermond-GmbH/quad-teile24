<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Acl;

use Pickware\AclBundle\FeaturePermission\FeatureCategory;
use Pickware\AclBundle\FeaturePermission\FeaturePermission;
use Pickware\AclBundle\FeaturePermission\FeaturePermissionsProvider;
use Pickware\AuditLogBundle\FeatureFlag\AuditLogProdFeatureFlag;
use Pickware\AuditLogBundle\Model\AuditLogEntityChangeDefinition;
use Pickware\AuditLogBundle\Model\AuditLogEntryDefinition;
use Pickware\DalBundle\Translation;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(name: FeaturePermissionsProvider::DI_CONTAINER_TAG)]
class PickwareAuditLogFeaturePermissionsProvider extends FeaturePermissionsProvider
{
    // Granted to no role by default, so only administrators see the audit log until a merchant ticks it for a role.
    public const VIEW_AUDIT_LOG_PRIVILEGE = 'pickware_audit_log';
    private const CATEGORY_TECHNICAL_NAME = 'pickware_audit_log';

    public function __construct(FeatureFlagService $featureFlagService)
    {
        parent::__construct($featureFlagService->isActive(AuditLogProdFeatureFlag::NAME) ? [
            new FeatureCategory(
                technicalName: self::CATEGORY_TECHNICAL_NAME,
                translatedName: new Translation(
                    german: 'Audit-Log',
                    english: 'Audit log',
                ),
                featurePermissions: [
                    new FeaturePermission(
                        technicalName: self::VIEW_AUDIT_LOG_PRIVILEGE,
                        translatedName: new Translation(
                            german: 'Audit-Log ansehen',
                            english: 'View audit log',
                        ),
                        privileges: [
                            self::VIEW_AUDIT_LOG_PRIVILEGE,
                            AuditLogEntryDefinition::ENTITY_NAME . ':read',
                            AuditLogEntityChangeDefinition::ENTITY_NAME . ':read',
                        ],
                    ),
                ],
            ),
        ] : []);
    }
}
