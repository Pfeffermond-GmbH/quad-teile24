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
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Snapshots keep an audit log entry readable after the actor or via it names is deleted. A bundle that contributes an
 * attribution type provides the snapshot for it; a snapshot never carries an e-mail address.
 */
#[AutoconfigureTag(self::TAG_NAME)]
interface AttributionSnapshotProvider
{
    public const TAG_NAME = 'pickware_audit_log.attribution_snapshot_provider';

    /**
     * @return list<string>
     */
    public function getAttributionTypes(): array;

    /**
     * Must not fail for an id that names nothing, because a snapshot must never fail the write it describes.
     *
     * @return array<string, mixed>|null
     */
    public function createSnapshot(string $type, ?string $id, Context $context): ?array;
}
