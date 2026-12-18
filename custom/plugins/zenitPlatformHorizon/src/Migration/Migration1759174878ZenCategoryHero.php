<?php

declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1759174878ZenCategoryHero extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1759174878;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
        "UPDATE `theme`
         SET `config_values` = JSON_SET(
                JSON_REMOVE(`config_values`, '$.\"zen-category-image\"'),
                '$.\"zen-category-hero\"',
                JSON_EXTRACT(`config_values`, '$.\"zen-category-image\"')
            )
         WHERE `theme_json` LIKE '%@zenitPlatformHorizon%'
           AND `config_values` IS NOT NULL
           AND JSON_CONTAINS_PATH(`config_values`, 'one', '$.\"zen-category-image\"')"
        );
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}