<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiTokenAccessScope\Model;

use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeEntity;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenEntity;
use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class PickwareGraphqlApiTokenAccessScopeEntity extends Entity
{
    use EntityIdTrait;

    protected string $tokenId;
    protected ?PickwareGraphqlApiTokenEntity $token = null;
    protected string $accessScopeId;
    protected ?PickwareGraphqlAccessScopeEntity $accessScope = null;
    protected AccessLevel $accessLevel;

    public function getTokenId(): string
    {
        return $this->tokenId;
    }

    public function setTokenId(string $tokenId): void
    {
        $this->tokenId = $tokenId;
    }

    public function getToken(): ?PickwareGraphqlApiTokenEntity
    {
        return $this->token;
    }

    public function setToken(?PickwareGraphqlApiTokenEntity $token): void
    {
        $this->token = $token;
    }

    public function getAccessScopeId(): string
    {
        return $this->accessScopeId;
    }

    public function setAccessScopeId(string $accessScopeId): void
    {
        $this->accessScopeId = $accessScopeId;
    }

    public function getAccessScope(): ?PickwareGraphqlAccessScopeEntity
    {
        return $this->accessScope;
    }

    public function setAccessScope(?PickwareGraphqlAccessScopeEntity $accessScope): void
    {
        $this->accessScope = $accessScope;
    }

    public function getAccessLevel(): AccessLevel
    {
        return $this->accessLevel;
    }

    public function setAccessLevel(AccessLevel $accessLevel): void
    {
        $this->accessLevel = $accessLevel;
    }
}
