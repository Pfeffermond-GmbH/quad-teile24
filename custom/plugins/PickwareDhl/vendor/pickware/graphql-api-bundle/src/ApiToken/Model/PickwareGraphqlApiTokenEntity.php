<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiToken\Model;

use DateTimeInterface;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\GraphqlApiBundle\ApiTokenAccessScope\Model\PickwareGraphqlApiTokenAccessScopeCollection;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeSet;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\Integration\IntegrationEntity;
use Shopware\Core\System\User\UserEntity;

class PickwareGraphqlApiTokenEntity extends Entity
{
    use EntityIdTrait;

    protected string $name;
    protected string $integrationId;
    protected ?IntegrationEntity $integration = null;
    protected bool $active;
    protected ?string $deactivatedAccessKey = null;
    protected ?string $createdById = null;
    protected ?UserEntity $createdBy = null;
    protected ?PickwareGraphqlApiTokenAccessScopeCollection $accessScopeAssignments = null;
    protected ?string $supportGrantId = null;
    protected ?DateTimeInterface $supportAccessValidUntil = null;
    protected bool $supportAccessWriteGranted = false;

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getIntegrationId(): string
    {
        return $this->integrationId;
    }

    public function setIntegrationId(string $integrationId): void
    {
        $this->integrationId = $integrationId;
    }

    public function getIntegration(): ?IntegrationEntity
    {
        return $this->integration;
    }

    public function setIntegration(?IntegrationEntity $integration): void
    {
        $this->integration = $integration;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getDeactivatedAccessKey(): ?string
    {
        return $this->deactivatedAccessKey;
    }

    public function setDeactivatedAccessKey(?string $deactivatedAccessKey): void
    {
        $this->deactivatedAccessKey = $deactivatedAccessKey;
    }

    public function getCreatedById(): ?string
    {
        return $this->createdById;
    }

    public function setCreatedById(?string $createdById): void
    {
        $this->createdById = $createdById;
    }

    public function getCreatedBy(): ?UserEntity
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?UserEntity $createdBy): void
    {
        $this->createdBy = $createdBy;
    }

    public function getAccessScopeAssignments(): ?PickwareGraphqlApiTokenAccessScopeCollection
    {
        return $this->accessScopeAssignments;
    }

    public function setAccessScopeAssignments(?PickwareGraphqlApiTokenAccessScopeCollection $accessScopeAssignments): void
    {
        $this->accessScopeAssignments = $accessScopeAssignments;
    }

    /**
     * Requires the `accessScopeAssignments.accessScope` association to be loaded.
     */
    public function accessScopeSet(): GraphQLAccessScopeSet
    {
        if ($this->accessScopeAssignments === null) {
            throw new AssociationNotLoadedException('accessScopeAssignments', $this);
        }
        $levels = [];
        foreach ($this->accessScopeAssignments as $assignment) {
            $scope = $assignment->getAccessScope();
            if ($scope === null) {
                throw new AssociationNotLoadedException('accessScope', $assignment);
            }
            $levels[$scope->getTechnicalName()] = $assignment->getAccessLevel();
        }

        return new GraphQLAccessScopeSet($levels);
    }

    public function getSupportGrantId(): ?string
    {
        return $this->supportGrantId;
    }

    public function setSupportGrantId(?string $supportGrantId): void
    {
        $this->supportGrantId = $supportGrantId;
    }

    public function getSupportAccessValidUntil(): ?DateTimeInterface
    {
        return $this->supportAccessValidUntil;
    }

    public function setSupportAccessValidUntil(?DateTimeInterface $supportAccessValidUntil): void
    {
        $this->supportAccessValidUntil = $supportAccessValidUntil;
    }

    public function isSupportAccessWriteGranted(): bool
    {
        return $this->supportAccessWriteGranted;
    }

    public function setSupportAccessWriteGranted(bool $supportAccessWriteGranted): void
    {
        $this->supportAccessWriteGranted = $supportAccessWriteGranted;
    }
}
