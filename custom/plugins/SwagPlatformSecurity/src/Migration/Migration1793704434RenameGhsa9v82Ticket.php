<?php declare(strict_types=1);

namespace Swag\Security\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1793704434RenameGhsa9v82Ticket extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1793704434;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'UPDATE IGNORE `swag_security_config` SET `ticket` = :new WHERE `ticket` = :old',
            ['new' => 'GHSA-9v82-vcjx-m76j', 'old' => 'GHSA-9v82-vcjxm-76j'],
        );

        $connection->executeStatement(
            'DELETE FROM `swag_security_config` WHERE `ticket` = :old',
            ['old' => 'GHSA-9v82-vcjxm-76j'],
        );
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
