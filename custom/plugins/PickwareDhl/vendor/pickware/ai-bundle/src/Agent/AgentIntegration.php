<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class AgentIntegration
{
    public function __construct(
        private readonly string $integrationId,
        private readonly string $aclRoleId,
        private readonly AgentRuntimeCredentials $credentials,
    ) {}

    public function getIntegrationId(): string
    {
        return $this->integrationId;
    }

    public function getAclRoleId(): string
    {
        return $this->aclRoleId;
    }

    public function getCredentials(): AgentRuntimeCredentials
    {
        return $this->credentials;
    }
}
