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

use DateTimeImmutable;
use DateTimeZone;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\FragmentDefinitionNode;
use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\InlineFragmentNode;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Language\AST\SelectionSetNode;
use JsonException;
use Pickware\PhpStandardLibrary\Json\Json;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\HttpFoundation\Request;

#[Exclude]
final class GraphQLRequestDiagnostic
{
    private const OPERATION_NAME_MAX_LENGTH = 255;
    public const STATUS_SUCCESS = 'success';
    public const STATUS_GRAPHQL_ERROR = 'graphql_error';
    public const STATUS_BAD_REQUEST = 'bad_request';
    public const STATUS_UNAUTHORIZED = 'unauthorized';
    public const STATUS_FORBIDDEN = 'forbidden';
    public const STATUS_API_DISABLED = 'api_disabled';
    public const STATUS_UNSUPPORTED_VERSION = 'unsupported_version';
    public const STATUS_THROTTLED = 'throttled';
    public const STATUS_MAX_COST_EXCEEDED = 'max_cost_exceeded';
    public const STATUS_UNHANDLED = 'unhandled';
    public const PHASE_UNSUPPORTED_VERSION = 'unsupported_version';
    public const PHASE_API_DISABLED = 'api_disabled';
    public const PHASE_REQUEST_DECODE = 'request_decode';
    public const PHASE_AUTHENTICATION = 'authentication';
    public const PHASE_SYNTAX = 'syntax';
    public const PHASE_MUTATION_DISABLED = 'mutation_disabled';
    public const PHASE_VALIDATION = 'validation';
    public const PHASE_RATE_LIMIT = 'rate_limit';
    public const PHASE_EXECUTION = 'execution';
    public const PHASE_UNHANDLED = 'unhandled';

    private string $requestId;
    private string $requestedApiVersion;
    private ?string $resolvedApiVersion = null;
    private ?string $operationName;
    private ?string $requestBody = null;

    /** @var list<string>|null */
    private ?array $sensitiveValues = null;

    private ?string $integrationId = null;
    private ?string $tokenId = null;
    private ?int $requestedQueryCost = null;
    private ?string $operationType = null;

    /** @var list<string>|null */
    private ?array $rootFields = null;

    /** @var array<string, mixed>|null */
    private ?array $throttleStatus = null;

    private string $statusClassification = self::STATUS_UNHANDLED;
    private ?string $errorPhase = null;
    private DateTimeImmutable $startedAt;
    private float $startedAtTimestamp;

    public static function start(Request $request, string $requestedApiVersion, string $requestId): self
    {
        return new self($request->getContent(), $requestedApiVersion, $requestId);
    }

    private function __construct(string $requestBody, string $requestedApiVersion, string $requestId)
    {
        $this->requestId = $requestId;
        $this->requestedApiVersion = $requestedApiVersion;
        $this->operationName = $this->extractOperationName($requestBody);
        $this->startedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->startedAtTimestamp = microtime(true);
    }

    public function setLoggableRequestBody(string $redactedRequestBody): void
    {
        $this->requestBody = $redactedRequestBody;
    }

    /**
     * @param list<string> $sensitiveValues
     */
    public function setSensitiveValues(array $sensitiveValues): void
    {
        $this->sensitiveValues = $sensitiveValues;
    }

    public function setResolvedApiVersion(string $resolvedApiVersion): void
    {
        $this->resolvedApiVersion = $resolvedApiVersion;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function setOperationNameFromPayload(array $payload): void
    {
        $this->operationName = $this->normalizeOperationName($payload['operationName'] ?? null);
    }

    public function setTokenContext(string $integrationId, string $tokenId): void
    {
        $this->integrationId = $integrationId;
        $this->tokenId = $tokenId;
    }

    public function setRequestedQueryCost(int $requestedQueryCost): void
    {
        $this->requestedQueryCost = $requestedQueryCost;
    }

    public function setExecutedOperation(OperationDefinitionNode $operation): void
    {
        $this->operationType = $operation->operation;
    }

    public function setRootFieldsOf(OperationDefinitionNode $operation, DocumentNode $document): void
    {
        $fragments = [];
        foreach ($document->definitions as $definition) {
            if ($definition instanceof FragmentDefinitionNode) {
                $fragments[$definition->name->value] = $definition;
            }
        }

        $rootFields = array_values(array_unique($this->collectFieldNames($operation->selectionSet, $fragments)));
        sort($rootFields);
        $this->rootFields = $rootFields;
    }

    /**
     * @param array<string, mixed> $throttleStatus
     */
    public function setThrottleStatus(array $throttleStatus): void
    {
        $this->throttleStatus = $throttleStatus;
    }

    public function setPendingErrorPhase(string $errorPhase): void
    {
        $this->errorPhase = $errorPhase;
    }

    public function clearPendingErrorPhase(): void
    {
        $this->errorPhase = null;
    }

    public function setOutcome(string $statusClassification, ?string $errorPhase = null): void
    {
        $this->statusClassification = $statusClassification;
        $this->errorPhase = $errorPhase;
    }

    public function getRequestId(): string
    {
        return $this->requestId;
    }

    public function getRequestedApiVersion(): string
    {
        return $this->requestedApiVersion;
    }

    public function getResolvedApiVersion(): ?string
    {
        return $this->resolvedApiVersion;
    }

    public function getOperationName(): ?string
    {
        return $this->operationName;
    }

    public function getRequestBody(): ?string
    {
        return $this->requestBody;
    }

    /**
     * @return list<string>|null null until the request was parsed and checked for sensitive values
     */
    public function getSensitiveValues(): ?array
    {
        return $this->sensitiveValues;
    }

    public function getIntegrationId(): ?string
    {
        return $this->integrationId;
    }

    public function getTokenId(): ?string
    {
        return $this->tokenId;
    }

    public function getRequestedQueryCost(): ?int
    {
        return $this->requestedQueryCost;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getThrottleStatus(): ?array
    {
        return $this->throttleStatus;
    }

    public function getOperationType(): ?string
    {
        return $this->operationType;
    }

    /**
     * @return list<string>|null
     */
    public function getRootFields(): ?array
    {
        return $this->rootFields;
    }

    public function getStatusClassification(): string
    {
        return $this->statusClassification;
    }

    public function getErrorPhase(): ?string
    {
        return $this->errorPhase;
    }

    public function getStartedAt(): DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function runtimeMs(): int
    {
        return max(0, (int) round((microtime(true) - $this->startedAtTimestamp) * 1000));
    }

    /**
     * @param array<string, FragmentDefinitionNode> $fragments
     * @return list<string>
     */
    private function collectFieldNames(SelectionSetNode $selectionSet, array $fragments): array
    {
        $fieldNames = [];
        foreach ($selectionSet->selections as $selection) {
            if ($selection instanceof FieldNode) {
                // Introspection fields such as `__typename` are not part of the API surface.
                if (!str_starts_with($selection->name->value, '__')) {
                    $fieldNames[] = $selection->name->value;
                }
            } elseif ($selection instanceof InlineFragmentNode) {
                array_push($fieldNames, ...$this->collectFieldNames($selection->selectionSet, $fragments));
            } elseif ($selection instanceof FragmentSpreadNode) {
                array_push(
                    $fieldNames,
                    ...$this->collectFieldNames($fragments[$selection->name->value]->selectionSet, $fragments),
                );
            }
        }

        return $fieldNames;
    }

    private function extractOperationName(string $requestBody): ?string
    {
        if ($requestBody === '') {
            return null;
        }

        try {
            $decoded = Json::decodeToArray($requestBody);
        } catch (JsonException) {
            return null;
        }

        if (!is_array($decoded)) {
            return null;
        }

        return $this->normalizeOperationName($decoded['operationName'] ?? null);
    }

    private function normalizeOperationName(mixed $operationName): ?string
    {
        if (!is_string($operationName)) {
            return null;
        }

        return mb_substr($operationName, 0, self::OPERATION_NAME_MAX_LENGTH);
    }
}
