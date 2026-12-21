<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Attribution;

use Pickware\AuditLogBundle\Attribution\AttributionSnapshotProvider;
use Pickware\DalBundle\EntityManager;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Shopware\Core\Framework\Context;

class OAuthClientAttributionSnapshotProvider implements AttributionSnapshotProvider
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function getAttributionTypes(): array
    {
        return [OAuthClientAttributionContributor::VIA_TYPE];
    }

    /**
     * @return array{name: string, softwareId: ?string, clientUri: ?string}|null
     */
    public function createSnapshot(string $type, ?string $id, Context $context): ?array
    {
        if ($id === null) {
            return null;
        }

        /** @var PickwareOAuthClientEntity|null $client */
        $client = $this->entityManager->findByPrimaryKey(PickwareOAuthClientDefinition::class, $id, $context);
        if ($client === null) {
            return null;
        }

        return [
            'name' => $client->getName(),
            'softwareId' => $client->getSoftwareId(),
            'clientUri' => $client->getClientUri(),
        ];
    }
}
