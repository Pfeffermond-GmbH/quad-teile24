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
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\UsageTelemetryContracts\ReportPeriod;
use Pickware\UsageTelemetryContracts\TelemetryCollectorInterface;
use Pickware\UsageTelemetryContracts\TelemetryEvent;
use Shopware\Core\Framework\Context;

class GraphqlApiMetricsCollector implements TelemetryCollectorInterface
{
    public const EVENT_NAME = 'shop_metrics_graphql_api';
    public const SCHEMA_VERSION = 3;
    public const ROOT_FIELD_EVENT_NAME = 'shop_metrics_graphql_api_root_field';
    public const ROOT_FIELD_SCHEMA_VERSION = 2;

    public function __construct(private readonly Connection $connection) {}

    public function collect(ReportPeriod $period, Context $context): array
    {
        $measures = [
            'active_tokens' => (int) $this->connection->fetchOne(
                <<<'SQL'
                    SELECT COUNT(*)
                    FROM `pickware_graphql_api_token`
                    WHERE `active` = 1
                        AND `support_grant_id` IS NULL
                    SQL,
            ),
            'requests' => 0,
            'requests_queries' => 0,
            'requests_mutations' => 0,
        ];

        $rootFieldMeasures = [];
        foreach ($this->fetchRequestCounts($period) as $row) {
            $requests = (int) $row['requests'];
            $apiVersion = $row['resolvedApiVersion'] ?? 'unsupported';
            $versionKey = 'requests_api_version_' . $apiVersion;
            $measures[$versionKey] = ($measures[$versionKey] ?? 0) + $requests;
            $statusKey = 'requests_status_' . $row['statusClassification'];
            $measures[$statusKey] = ($measures[$statusKey] ?? 0) + $requests;
            $measures['requests'] += $requests;
            $operationTypeKey = match ($row['operationType']) {
                'query' => 'requests_queries',
                'mutation' => 'requests_mutations',
                default => null,
            };
            if ($operationTypeKey !== null) {
                $measures[$operationTypeKey] += $requests;
            }
            if ($row['rootFields'] === null) {
                continue;
            }

            /** @var list<string> $rootFields */
            $rootFields = Json::decodeToArray($row['rootFields']);
            foreach ($rootFields as $rootField) {
                $rootFieldMeasures[$apiVersion][$rootField] ??= ['requests' => 0];
                $rootFieldMeasures[$apiVersion][$rootField]['requests'] += $requests;
                $rootFieldMeasures[$apiVersion][$rootField][$statusKey] = ($rootFieldMeasures[$apiVersion][$rootField][$statusKey] ?? 0) + $requests;
            }
        }

        $events = [new TelemetryEvent(self::EVENT_NAME, self::SCHEMA_VERSION, dimensions: [], measures: $measures)];
        ksort($rootFieldMeasures);
        foreach ($rootFieldMeasures as $apiVersion => $measuresByRootField) {
            ksort($measuresByRootField);
            foreach ($measuresByRootField as $rootField => $rootFieldMeasure) {
                $events[] = new TelemetryEvent(
                    self::ROOT_FIELD_EVENT_NAME,
                    self::ROOT_FIELD_SCHEMA_VERSION,
                    dimensions: [
                        'api_version' => (string) $apiVersion,
                        'root_field' => (string) $rootField,
                    ],
                    measures: $rootFieldMeasure,
                );
            }
        }

        return $events;
    }

    /**
     * @return list<array{resolvedApiVersion: ?string, statusClassification: string, operationType: ?string, rootFields: ?string, requests: int|string}>
     */
    private function fetchRequestCounts(ReportPeriod $period): array
    {
        /** @var list<array{resolvedApiVersion: ?string, statusClassification: string, operationType: ?string, rootFields: ?string, requests: int|string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT
                    `count`.`resolved_api_version` AS `resolvedApiVersion`,
                    `count`.`status_classification` AS `statusClassification`,
                    `count`.`operation_type` AS `operationType`,
                    `count`.`root_fields` AS `rootFields`,
                    SUM(`count`.`requests`) AS `requests`
                FROM `pickware_graphql_request_daily_count` AS `count`
                LEFT JOIN `pickware_graphql_api_token` AS `token`
                    ON `token`.`id` = `count`.`token_id`
                WHERE `count`.`day` >= :start
                    AND `count`.`day` < :end
                    AND `token`.`support_grant_id` IS NULL
                GROUP BY `resolvedApiVersion`, `statusClassification`, `operationType`, `rootFields`
                SQL,
            [
                'start' => $period->getStart()->format('Y-m-d'),
                'end' => $period->getEnd()->format('Y-m-d'),
            ],
        );

        return $rows;
    }
}
