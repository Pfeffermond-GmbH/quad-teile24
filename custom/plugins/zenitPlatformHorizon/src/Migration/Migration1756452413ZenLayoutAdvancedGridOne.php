<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1756452413ZenLayoutAdvancedGridOne extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1755627830;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'UPDATE `cms_block` SET `type` = :to WHERE `type` = :from',
            [
                'to'   => 'zen-layout-advanced-grid-5-7',
                'from' => 'zen-layout-advanced-grid-one',
            ]
        );

        $connection->executeStatement(
            'UPDATE `cms_block` SET `type` = :to WHERE `type` = :from',
            [
                'to'   => 'zen-layout-advanced-grid-5-7-reversed',
                'from' => 'zen-layout-advanced-grid-one-reversed',
            ]
        );
    }
}
