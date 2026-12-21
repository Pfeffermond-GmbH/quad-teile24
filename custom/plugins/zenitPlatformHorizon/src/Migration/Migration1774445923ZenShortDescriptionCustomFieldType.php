<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1774445923ZenShortDescriptionCustomFieldType extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1774445923;
    }

    public function update(Connection $connection): void
    {
        // change custom field type from 'text' to 'html'
        $connection->executeStatement("
            UPDATE `custom_field`
            SET `type` = 'html'
            WHERE `name` = 'zenit_horizon_short_description';
        ");
    }
}