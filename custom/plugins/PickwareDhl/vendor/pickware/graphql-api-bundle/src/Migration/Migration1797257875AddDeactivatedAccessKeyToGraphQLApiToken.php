<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\Util\AccessKeyHelper;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1797257875AddDeactivatedAccessKeyToGraphQLApiToken extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1797257875;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `pickware_graphql_api_token`
                ADD COLUMN `deactivated_access_key` VARCHAR(255) NULL
                    AFTER `active`;',
        );

        // Tokens deactivated before this migration still authenticate. A shop holds a handful of tokens at most.
        $deactivatedTokens = $connection->fetchAllAssociative(
            'SELECT `token`.`id` AS `tokenId`, `integration`.`id` AS `integrationId`, `integration`.`access_key` AS `accessKey`
            FROM `pickware_graphql_api_token` `token`
            INNER JOIN `integration` ON `integration`.`id` = `token`.`integration_id`
            WHERE `token`.`active` = 0',
        );
        foreach ($deactivatedTokens as $deactivatedToken) {
            $connection->executeStatement(
                'UPDATE `pickware_graphql_api_token` SET `deactivated_access_key` = :accessKey WHERE `id` = :tokenId',
                [
                    'accessKey' => $deactivatedToken['accessKey'],
                    'tokenId' => $deactivatedToken['tokenId'],
                ],
            );
            $connection->executeStatement(
                'UPDATE `integration` SET `access_key` = :accessKey WHERE `id` = :integrationId',
                [
                    'accessKey' => AccessKeyHelper::generateAccessKey('integration'),
                    'integrationId' => $deactivatedToken['integrationId'],
                ],
            );
        }
    }

    public function updateDestructive(Connection $connection): void {}
}
