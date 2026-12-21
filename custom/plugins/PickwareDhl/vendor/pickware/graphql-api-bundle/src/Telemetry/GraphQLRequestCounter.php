<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Telemetry;

use Doctrine\DBAL\Connection;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\BusinessDomainBundle\TableBusinessDomain;
use Pickware\GraphqlApiBundle\Diagnostics\GraphQLRequestDiagnostic;
use Pickware\PhpStandardLibrary\Json\Json;
use Psr\Log\LoggerInterface;
use Throwable;

#[TableBusinessDomain('pickware_graphql_request_daily_count', Domain::System)]
final class GraphQLRequestCounter
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
    ) {}

    public function count(GraphQLRequestDiagnostic $diagnostic): void
    {
        $rootFields = $diagnostic->getRootFields();
        $row = [
            'day' => $diagnostic->getStartedAt()->format('Y-m-d'),
            'tokenId' => $diagnostic->getTokenId(),
            'resolvedApiVersion' => $diagnostic->getResolvedApiVersion(),
            'statusClassification' => $diagnostic->getStatusClassification(),
            'operationType' => $diagnostic->getOperationType(),
            'rootFields' => $rootFields === null ? null : Json::stringify($rootFields),
        ];
        $row['id'] = md5(Json::stringify($row));

        try {
            // Nearly every request increments an existing row, which locks only that row, unlike the upsert's next-key lock.
            $updatedRows = $this->connection->executeStatement(
                'UPDATE `pickware_graphql_request_daily_count` SET `requests` = `requests` + 1 WHERE `id` = UNHEX(:id)',
                ['id' => $row['id']],
            );
            if ($updatedRows > 0) {
                return;
            }

            $this->connection->executeStatement(
                <<<'SQL'
                    INSERT INTO `pickware_graphql_request_daily_count` (
                        `id`,
                        `day`,
                        `token_id`,
                        `resolved_api_version`,
                        `status_classification`,
                        `operation_type`,
                        `root_fields`,
                        `requests`
                    ) VALUES (
                        UNHEX(:id),
                        :day,
                        UNHEX(:tokenId),
                        :resolvedApiVersion,
                        :statusClassification,
                        :operationType,
                        :rootFields,
                        1
                    )
                    ON DUPLICATE KEY UPDATE `requests` = `requests` + 1
                    SQL,
                $row,
            );
        } catch (Throwable $throwable) {
            $this->logger->error('Failed to count a Pickware GraphQL request for telemetry', [
                'requestId' => $diagnostic->getRequestId(),
                'exception' => $throwable,
            ]);
        }
    }
}
