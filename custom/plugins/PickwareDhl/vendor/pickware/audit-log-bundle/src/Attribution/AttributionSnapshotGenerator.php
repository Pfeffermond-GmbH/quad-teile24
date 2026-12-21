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

use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;

class AttributionSnapshotGenerator
{
    /**
     * @param iterable<AttributionSnapshotProvider> $providers
     */
    public function __construct(
        #[TaggedIterator(AttributionSnapshotProvider::TAG_NAME)]
        private readonly iterable $providers,
    ) {}

    /**
     * A type no installed bundle provides a snapshot for still identifies its actor or via by type and id.
     *
     * @return array<string, mixed>|null
     */
    public function createSnapshot(string $type, ?string $id, Context $context): ?array
    {
        foreach ($this->providers as $provider) {
            if (in_array($type, $provider->getAttributionTypes(), true)) {
                return $provider->createSnapshot($type, $id, $context);
            }
        }

        return null;
    }
}
