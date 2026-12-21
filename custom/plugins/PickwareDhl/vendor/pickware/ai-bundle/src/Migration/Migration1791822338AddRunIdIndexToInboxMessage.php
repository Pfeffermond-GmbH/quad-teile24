<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Migration;

use Doctrine\DBAL\Connection;
use function Pickware\InstallationLibrary\Migration\addIndexesIfMissing;

use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1791822338AddRunIdIndexToInboxMessage extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1791822338;
    }

    public function update(Connection $connection): void
    {
        // Small wherever this runs: inbox messages can only exist behind the agents development feature flag so far.
        addIndexesIfMissing($connection, 'pickware_ai_inbox_message', [
            // The Pickware agent's proposal is looked up by the review run that posted it.
            'pickware_ai_inbox_message.idx.run_id' => '`run_id`',
        ]);
    }

    public function updateDestructive(Connection $connection): void {}
}
