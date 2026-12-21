<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\AccessScope\Model;

use Pickware\GraphqlApiBundle\ApiTokenAccessScope\Model\PickwareGraphqlApiTokenAccessScopeCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class PickwareGraphqlAccessScopeEntity extends Entity
{
    use EntityIdTrait;

    protected string $technicalName;

    /** @var list<string> */
    protected array $readAclPrivileges;

    /** @var list<string> */
    protected array $writeAclPrivileges;

    protected bool $deprecated;
    protected ?string $replacementTechnicalName = null;
    protected ?PickwareGraphqlApiTokenAccessScopeCollection $tokenAssignments = null;

    public function getTechnicalName(): string
    {
        return $this->technicalName;
    }

    public function setTechnicalName(string $technicalName): void
    {
        $this->technicalName = $technicalName;
    }

    /**
     * @return list<string>
     */
    public function getReadAclPrivileges(): array
    {
        return $this->readAclPrivileges;
    }

    /**
     * @param list<string> $readAclPrivileges
     */
    public function setReadAclPrivileges(array $readAclPrivileges): void
    {
        $this->readAclPrivileges = $readAclPrivileges;
    }

    /**
     * @return list<string>
     */
    public function getWriteAclPrivileges(): array
    {
        return $this->writeAclPrivileges;
    }

    /**
     * @param list<string> $writeAclPrivileges
     */
    public function setWriteAclPrivileges(array $writeAclPrivileges): void
    {
        $this->writeAclPrivileges = $writeAclPrivileges;
    }

    public function isDeprecated(): bool
    {
        return $this->deprecated;
    }

    public function setDeprecated(bool $deprecated): void
    {
        $this->deprecated = $deprecated;
    }

    public function getReplacementTechnicalName(): ?string
    {
        return $this->replacementTechnicalName;
    }

    public function setReplacementTechnicalName(?string $replacementTechnicalName): void
    {
        $this->replacementTechnicalName = $replacementTechnicalName;
    }

    public function getTokenAssignments(): ?PickwareGraphqlApiTokenAccessScopeCollection
    {
        return $this->tokenAssignments;
    }

    public function setTokenAssignments(?PickwareGraphqlApiTokenAccessScopeCollection $tokenAssignments): void
    {
        $this->tokenAssignments = $tokenAssignments;
    }
}
