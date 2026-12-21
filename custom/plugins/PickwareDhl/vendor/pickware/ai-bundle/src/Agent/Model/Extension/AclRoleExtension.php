<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Model\Extension;

use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\DalBundle\AbstractCompatibilityEntityExtension;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class AclRoleExtension extends AbstractCompatibilityEntityExtension
{
    public function extendFields(FieldCollection $collection): void
    {
        // No delete flag: the foreign key unlinks the agent itself, and the update command a SetNullOnDelete flag adds
        // would be a write to the Pickware agent, which PickwareAgentWriteRestrictorSubscriber rejects.
        $collection->add(
            new OneToOneAssociationField(
                propertyName: 'pickwareAiAgent',
                storageName: 'id',
                referenceField: 'acl_role_id',
                referenceClass: AgentDefinition::class,
                autoload: false,
            ),
        );
    }

    protected function getEntityDefinitionClassName(): string
    {
        return AclRoleDefinition::class;
    }
}
