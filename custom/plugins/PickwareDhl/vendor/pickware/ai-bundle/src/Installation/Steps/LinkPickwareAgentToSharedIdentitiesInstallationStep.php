<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Installation\Steps;

use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Acl\PickwareAiAgentAclRoleFactory;
use Pickware\AiBundle\Agent\AgentRuntimeIntegrationProvisioner;
use Pickware\AiBundle\Agent\Model\AgentDefinition;

/**
 * The Pickware agent owns the review role and the shared integration, so both are recognised like the role and the
 * integration of any other agent. The shared integration only exists once the agent runtime tenant was provisioned.
 */
class LinkPickwareAgentToSharedIdentitiesInstallationStep
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function execute(): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                UPDATE `pickware_ai_agent`
                SET
                    `acl_role_id` = (SELECT `id` FROM `acl_role` WHERE `id` = :aclRoleId),
                    `integration_id` = (SELECT `id` FROM `integration` WHERE `id` = :integrationId)
                WHERE `id` = :pickwareAgentId
                SQL,
            [
                'aclRoleId' => PickwareAiAgentAclRoleFactory::PICKWARE_AI_AGENT_ACL_ROLE_ID_BIN,
                'integrationId' => AgentRuntimeIntegrationProvisioner::AGENT_RUNTIME_INTEGRATION_ID_BIN,
                'pickwareAgentId' => AgentDefinition::PICKWARE_AGENT_ID_BIN,
            ],
        );
    }
}
