<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * Removes the stored values of the dropped font weight fields, which break the theme config validation.
 *
 * @internal
 */
class Migration1795011357ZenRemoveFontWeightConfig extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1795011357;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            "UPDATE `theme`
             SET `config_values` = JSON_REMOVE(`config_values`, :basePath, :headlinePath)
             WHERE JSON_VALID(`config_values`)
               AND JSON_CONTAINS_PATH(`config_values`, 'one', :basePath, :headlinePath)",
            [
                'basePath' => '$."zen-font-family-base-weight"',
                'headlinePath' => '$."zen-font-family-headline-weight"',
            ]
        );
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
