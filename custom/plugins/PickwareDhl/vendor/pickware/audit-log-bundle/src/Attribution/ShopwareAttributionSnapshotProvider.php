<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Attribution;

use Pickware\DalBundle\EntityManager;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Shopware\Core\System\Integration\IntegrationEntity;
use Shopware\Core\System\User\UserDefinition;
use Shopware\Core\System\User\UserEntity;

class ShopwareAttributionSnapshotProvider implements AttributionSnapshotProvider
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function getAttributionTypes(): array
    {
        return [
            Actor::TYPE_USER,
            Actor::TYPE_INTEGRATION,
            Actor::TYPE_SYSTEM,
        ];
    }

    public function createSnapshot(string $type, ?string $id, Context $context): ?array
    {
        if ($id === null) {
            return null;
        }

        return match ($type) {
            Actor::TYPE_USER => $this->createUserSnapshot($id, $context),
            Actor::TYPE_INTEGRATION => $this->createIntegrationSnapshot($id, $context),
            default => null,
        };
    }

    /**
     * @return array{username: string, firstName: string, lastName: string}|null
     */
    private function createUserSnapshot(string $userId, Context $context): ?array
    {
        /** @var UserEntity|null $user */
        $user = $this->entityManager->findByPrimaryKey(UserDefinition::class, $userId, $context);
        if ($user === null) {
            return null;
        }

        return [
            'username' => $user->getUsername(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
        ];
    }

    /**
     * @return array{label: string}|null
     */
    private function createIntegrationSnapshot(string $integrationId, Context $context): ?array
    {
        /** @var IntegrationEntity|null $integration */
        $integration = $this->entityManager->findByPrimaryKey(IntegrationDefinition::class, $integrationId, $context);
        if ($integration === null) {
            return null;
        }

        return ['label' => $integration->getLabel()];
    }
}
