<?php

declare(strict_types=1);

namespace Melomate\CustomerGroupTax;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;

class MelomCustomerGroupTax extends Plugin
{
    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        $connection = $this->container->get(Connection::class);

        $this->dropTable($connection);
    }

    private function dropTable(Connection $connection): void
    {
        $tableName = 'melom_customer_group_tax';

        $connection->executeStatement("DROP TABLE IF EXISTS `$tableName`");
    }
}
