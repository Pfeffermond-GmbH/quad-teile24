<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Diagnostics;

use Doctrine\DBAL\Connection;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\BusinessDomainBundle\TableBusinessDomain;
use Pickware\PhpStandardLibrary\Json\Json;
use Psr\Log\LoggerInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Throwable;

#[TableBusinessDomain('pickware_graphql_request_diagnostic_log', Domain::System)]
final class GraphQLRequestDiagnosticLogger
{
    private const REDACTED_SECRET = '[REDACTED]';
    public const MAX_STORED_BODY_BYTES = 65536;
    private const TRUNCATION_SUFFIX = '…[TRUNCATED]';

    // Replacing a shorter unquoted value would garble unrelated parts of the response.
    private const MIN_UNQUOTED_SENSITIVE_VALUE_LENGTH = 4;

    /**
     * @param iterable<GraphQLRequestDiagnosticSecretSource> $secretSources
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
        #[AutowireIterator(GraphQLRequestDiagnosticSecretSource::class)]
        private readonly iterable $secretSources,
    ) {}

    public function log(GraphQLRequestDiagnostic $diagnostic, ?JsonResponse $response): void
    {
        try {
            $this->connection->executeStatement(
                'INSERT INTO `pickware_graphql_request_diagnostic_log` (
                    `id`,
                    `request_id`,
                    `requested_api_version`,
                    `resolved_api_version`,
                    `operation_name`,
                    `request_body`,
                    `response_body`,
                    `http_status`,
                    `status_classification`,
                    `error_phase`,
                    `integration_id`,
                    `token_id`,
                    `requested_query_cost`,
                    `throttle_status`,
                    `root_fields`,
                    `operation_type`,
                    `started_at`,
                    `runtime_ms`,
                    `created_at`
                ) VALUES (
                    UNHEX(:id),
                    :requestId,
                    :requestedApiVersion,
                    :resolvedApiVersion,
                    :operationName,
                    :requestBody,
                    :responseBody,
                    :httpStatus,
                    :statusClassification,
                    :errorPhase,
                    UNHEX(:integrationId),
                    UNHEX(:tokenId),
                    :requestedQueryCost,
                    :throttleStatus,
                    :rootFields,
                    :operationType,
                    :startedAt,
                    :runtimeMs,
                    UTC_TIMESTAMP(3)
                )',
                [
                    'id' => Uuid::randomHex(),
                    'requestId' => $diagnostic->getRequestId(),
                    'requestedApiVersion' => $diagnostic->getRequestedApiVersion(),
                    'resolvedApiVersion' => $diagnostic->getResolvedApiVersion(),
                    'operationName' => $diagnostic->getOperationName(),
                    'requestBody' => self::truncate($diagnostic->getRequestBody()),
                    'responseBody' => self::truncate($this->responseBody($diagnostic, $response)),
                    'httpStatus' => $response?->getStatusCode(),
                    'statusClassification' => $diagnostic->getStatusClassification(),
                    'errorPhase' => $diagnostic->getErrorPhase(),
                    'integrationId' => $diagnostic->getIntegrationId(),
                    'tokenId' => $diagnostic->getTokenId(),
                    'requestedQueryCost' => $diagnostic->getRequestedQueryCost(),
                    'throttleStatus' => $this->throttleStatus($diagnostic),
                    'rootFields' => $this->rootFields($diagnostic),
                    'operationType' => $diagnostic->getOperationType(),
                    'startedAt' => $diagnostic->getStartedAt()->format(Defaults::STORAGE_DATE_TIME_FORMAT),
                    'runtimeMs' => $diagnostic->runtimeMs(),
                ],
            );
        } catch (Throwable $throwable) {
            $this->logger->warning('Failed to persist Pickware GraphQL request diagnostic log', [
                'requestId' => $diagnostic->getRequestId(),
                'exception' => $throwable,
            ]);
        }
    }

    private function responseBody(GraphQLRequestDiagnostic $diagnostic, ?JsonResponse $response): ?string
    {
        // Before the request was checked for sensitive values, an error may quote any part of it, so it is not kept. This
        // also drops the response of every request rejected before a token was resolved.
        $sensitiveValues = $diagnostic->getSensitiveValues();
        if ($response === null || $sensitiveValues === null) {
            return null;
        }

        $content = $response->getContent();
        if ($content === false) {
            return null;
        }

        foreach ($this->secretSources as $secretSource) {
            foreach ($secretSource->secretsHandedOutInCurrentRequest() as $secret) {
                $content = str_replace($secret, self::REDACTED_SECRET, $content);
            }
        }
        $encodingOptions = $response->getEncodingOptions() & ~JSON_THROW_ON_ERROR;
        $encode = static fn(string $value): string => Json::stringify($value, $encodingOptions);
        foreach ($sensitiveValues as $sensitiveValue) {
            // A quoted value is replaced at any length: as a JSON string of its own, and as the JSON a message quotes.
            $content = str_replace(
                [
                    $encode($sensitiveValue),
                    mb_substr($encode(Json::stringify($sensitiveValue)), 1, -1),
                ],
                [
                    $encode(GraphQLRequestRedactor::REDACTED),
                    mb_substr($encode(Json::stringify(GraphQLRequestRedactor::REDACTED)), 1, -1),
                ],
                $content,
            );
            if (mb_strlen($sensitiveValue) >= self::MIN_UNQUOTED_SENSITIVE_VALUE_LENGTH) {
                $content = str_replace(
                    [
                        $sensitiveValue,
                        mb_substr($encode($sensitiveValue), 1, -1),
                    ],
                    GraphQLRequestRedactor::REDACTED,
                    $content,
                );
            }
        }

        return $content;
    }

    private static function truncate(?string $body): ?string
    {
        if ($body === null || mb_strlen($body, '8bit') <= self::MAX_STORED_BODY_BYTES) {
            return $body;
        }

        return mb_strcut($body, 0, self::MAX_STORED_BODY_BYTES - mb_strlen(self::TRUNCATION_SUFFIX, '8bit')) . self::TRUNCATION_SUFFIX;
    }

    private function throttleStatus(GraphQLRequestDiagnostic $diagnostic): ?string
    {
        $throttleStatus = $diagnostic->getThrottleStatus();
        if ($throttleStatus === null) {
            return null;
        }

        return Json::stringify($throttleStatus);
    }

    private function rootFields(GraphQLRequestDiagnostic $diagnostic): ?string
    {
        $rootFields = $diagnostic->getRootFields();
        if ($rootFields === null) {
            return null;
        }

        return Json::stringify($rootFields);
    }
}
