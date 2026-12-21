<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1766472781ZenHeaderSet extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1766472781;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('
            DELETE r
            FROM custom_field_set_relation r
            INNER JOIN custom_field_set s ON s.id = r.set_id
            WHERE s.name = :oldName
        ', [
            'oldName' => 'zenit_horizon_header_set',
        ]);

        $connection->executeStatement('
            DELETE s
            FROM custom_field_set s
            WHERE s.name = :oldName
              AND NOT EXISTS (
                  SELECT 1 FROM custom_field cf WHERE cf.set_id = s.id
              )
              AND NOT EXISTS (
                  SELECT 1 FROM custom_field_set_relation r WHERE r.set_id = s.id
              )
        ', [
            'oldName' => 'zenit_horizon_header_set',
        ]);
    }
}
