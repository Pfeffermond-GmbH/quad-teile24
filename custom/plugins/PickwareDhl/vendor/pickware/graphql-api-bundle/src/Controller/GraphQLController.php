<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Controller;

use Closure;
use GraphQL\Error\Error;
use GraphQL\Error\SyntaxError;
use GraphQL\GraphQL;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\Parser;
use GraphQL\Type\Schema;
use GraphQL\Validator\Rules\QueryComplexity;
use JsonException;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\GraphqlApiBundle\Authentication\GraphQLTokenResolver;
use Pickware\GraphqlApiBundle\Diagnostics\GraphQLRequestDiagnostic;
use Pickware\GraphqlApiBundle\Diagnostics\GraphQLRequestDiagnosticLogger;
use Pickware\GraphqlApiBundle\Diagnostics\GraphQLRequestRedactor;
use Pickware\GraphqlApiBundle\PickwareGraphqlApiProdFeatureFlag;
use Pickware\GraphqlApiBundle\PickwareGraphqlCloudTransportProdFeatureFlag;
use Pickware\GraphqlApiBundle\PickwareGraphqlMutationsProdFeatureFlag;
use Pickware\GraphqlApiBundle\RateLimit\MaxCostExceededException;
use Pickware\GraphqlApiBundle\RateLimit\RateLimitResponseFactory;
use Pickware\GraphqlApiBundle\RateLimit\ThrottledException;
use Pickware\GraphqlApiBundle\RateLimit\ThrottleStatus;
use Pickware\GraphqlApiBundle\RateLimit\TokenBucketRepository;
use Pickware\GraphqlApiBundle\SupportAccess\SupportAccessService;
use Pickware\GraphqlApiBundle\Sync\AccessScopeRegistrySyncService;
use Pickware\GraphqlApiBundle\Sync\TokenRoleSyncService;
use Pickware\GraphqlApiBundle\Telemetry\GraphQLRequestCounter;
use Pickware\GraphqlApiBundle\Version\SunsetHeaderResolver;
use Pickware\GraphqlApiBundle\Version\SupportedGraphQlApiVersion;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Error\GraphQLErrorFormatter;
use Pickware\GraphqlBundle\Error\GraphQLForbiddenException;
use Pickware\GraphqlBundle\Error\GraphQLUnauthorizedException;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Execution\GraphQLExecutionContext;
use Pickware\GraphqlBundle\Execution\GraphQLOperationExecutor;
use Pickware\GraphqlBundle\Schema\SchemaProvider;
use Pickware\GraphqlBundle\Schema\ValidationRulesProvider;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\PhpStandardLibrary\Json\Json;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Profiling\Profiler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

/**
 * HTTP entry-point for the unified Pickware GraphQL endpoint.
 *
 * Per request the controller:
 *
 *  - decodes the standard `application/json` GraphQL-over-HTTP body —
 *    decode failures are translated into a structured `BAD_REQUEST`
 *    GraphQL response, never a bare HTTP 500;
 *  - runs the lazy registry sync if the global stale marker is set
 *    so the persisted catalog matches the registered
 *    {@see GraphQLAccessScope} services
 *    before any authorization decision is made;
 *  - resolves the calling principal to a wrapped Pickware GraphQL API
 *    token via {@see GraphQLTokenResolver}, rejecting non-wrapped
 *    Integrations and inactive tokens with `UNAUTHORIZED`;
 *  - syncs the dedicated Shopware ACL role for the resolved token via
 *    {@see TokenRoleSyncService}, so any drift between assignments and
 *    role privileges is corrected before resolvers consult ACLs;
 *  - executes the operation against the schema with a
 *    {@see GraphQLExecutionContext} as webonyx `contextValue` so resolvers
 *    receive the resolved scope set and the original Shopware
 *    {@see Context}.
 *
 * Every error path runs through {@see GraphQLErrorFormatter} so the
 * response is always a well-formed GraphQL JSON envelope; HTTP status
 * stays 200 even on failure (matching the GraphQL-over-HTTP spec).
 */
#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
final class GraphQLController
{
    /**
     * Symfony route requirement regex applied to the `{version}` path
     * segment. Pre-filters obviously malformed values before the
     * controller checks them against {@see SupportedGraphQlApiVersion}:
     * unrecognized shapes return a `404` via Symfony's router, while
     * syntactically valid but unsupported versions surface as `400`.
     */
    public const VERSION_ROUTE_REQUIREMENT = 'unstable|\\d{4}-\\d{2}(-unstable)?';

    public const ROUTE_PATH = '/api/graphql/{version}';
    public const ON_PREMISES_ROUTE_PATH = '/api/graphql';
    private const TRACE_CATEGORY = 'pickware.graphql';
    private const SPAN_REQUEST = 'pickware.graphql.request';
    private const SPAN_DECODE_REQUEST = 'pickware.graphql.decode_request';
    private const SPAN_AUTHENTICATE = 'pickware.graphql.authenticate';
    private const SPAN_SYNC_TOKEN_ROLE = 'pickware.graphql.sync_token_role';
    private const SPAN_PARSE = 'pickware.graphql.parse';
    private const SPAN_VALIDATE = 'pickware.graphql.validate';
    private const SPAN_RATE_LIMIT = 'pickware.graphql.rate_limit';
    private const SPAN_EXECUTE = 'pickware.graphql.execute';
    private const TRACE_ATTRIBUTE_REQUEST_ID = 'pickware.request_id';
    private const TRACE_ATTRIBUTE_REQUESTED_API_VERSION = 'pickware.graphql.requested_api_version';
    private const TRACE_ATTRIBUTE_API_VERSION = 'pickware.graphql.api_version';
    private const TRACE_ATTRIBUTE_OPERATION_NAME = 'graphql.operation.name';
    private const TRACE_ATTRIBUTE_INTEGRATION_ID = 'pickware.graphql.integration_id';
    private const TRACE_ATTRIBUTE_TOKEN_ID = 'pickware.graphql.token_id';

    public function __construct(
        private readonly SchemaProvider $schemaProvider,
        private readonly ValidationRulesProvider $validationRulesProvider,
        private readonly AccessScopeRegistrySyncService $accessScopeRegistrySync,
        private readonly GraphQLTokenResolver $tokenResolver,
        private readonly TokenRoleSyncService $tokenRoleSync,
        private readonly GraphQLErrorFormatter $errorFormatter,
        private readonly FeatureFlagService $featureFlagService,
        private readonly SupportAccessService $supportAccessService,
        private readonly SunsetHeaderResolver $sunsetHeaderResolver,
        private readonly TokenBucketRepository $tokenBucketRepository,
        private readonly RateLimitResponseFactory $rateLimitResponseFactory,
        private readonly GraphQLRequestDiagnosticLogger $diagnosticLogger,
        private readonly GraphQLRequestCounter $requestCounter,
        private readonly LoggerInterface $logger,
        private readonly GraphQLOperationExecutor $operationExecutor,
    ) {}

    #[Route(
        path: self::ROUTE_PATH,
        methods: ['POST'],
        requirements: ['version' => self::VERSION_ROUTE_REQUIREMENT],
    )]
    public function execute(Request $request, Context $context, string $version): JsonResponse
    {
        if (!$this->featureFlagService->isActive(PickwareGraphqlCloudTransportProdFeatureFlag::NAME)) {
            throw new NotFoundHttpException();
        }

        return $this->traced(
            $request,
            $version,
            function(GraphQLRequestDiagnostic $diagnostic, array &$traceTags) use ($request, $version, $context): JsonResponse {
                $supportedVersion = SupportedGraphQlApiVersion::tryFrom($version);
                if ($supportedVersion === null) {
                    $diagnostic->setOutcome(
                        GraphQLRequestDiagnostic::STATUS_UNSUPPORTED_VERSION,
                        GraphQLRequestDiagnostic::PHASE_UNSUPPORTED_VERSION,
                    );

                    return $this->unsupportedVersionResponse($version, $diagnostic->getRequestId());
                }
                $operation = $this->prepare(
                    $request,
                    $supportedVersion,
                    GraphQlDeployment::Cloud,
                    $diagnostic,
                    $traceTags,
                    $context,
                );
                if ($operation instanceof JsonResponse) {
                    return $operation;
                }

                return $this->rateLimit($operation);
            },
        );
    }

    #[Route(
        path: self::ON_PREMISES_ROUTE_PATH,
        methods: ['POST'],
    )]
    public function executeOnPremises(Request $request, Context $context): JsonResponse
    {
        if ($this->featureFlagService->isActive(PickwareGraphqlCloudTransportProdFeatureFlag::NAME)) {
            throw new NotFoundHttpException();
        }
        $version = SupportedGraphQlApiVersion::newestCut();

        return $this->traced(
            $request,
            $version->value,
            function(GraphQLRequestDiagnostic $diagnostic, array &$traceTags) use ($request, $version, $context): JsonResponse {
                $operation = $this->prepare(
                    $request,
                    $version,
                    GraphQlDeployment::OnPremises,
                    $diagnostic,
                    $traceTags,
                    $context,
                );
                if ($operation instanceof JsonResponse) {
                    return $operation;
                }

                return $this->respond($operation, $this->run($operation));
            },
        );
    }

    /**
     * @param Closure(GraphQLRequestDiagnostic, array<string, string>&): JsonResponse $handle
     */
    private function traced(Request $request, string $requestedVersion, Closure $handle): JsonResponse
    {
        $requestId = Uuid::randomHex();
        $diagnostic = GraphQLRequestDiagnostic::start($request, $requestedVersion, $requestId);
        $response = null;
        $traceTags = [];
        $this->addTraceTag($traceTags, self::TRACE_ATTRIBUTE_REQUEST_ID, $requestId);
        $this->addTraceTag($traceTags, self::TRACE_ATTRIBUTE_REQUESTED_API_VERSION, $requestedVersion);
        $this->addTraceTag($traceTags, self::TRACE_ATTRIBUTE_OPERATION_NAME, $diagnostic->getOperationName());

        try {
            return Profiler::trace(
                self::SPAN_REQUEST,
                function() use ($handle, $diagnostic, &$response, &$traceTags): JsonResponse {
                    try {
                        $response = $handle($diagnostic, $traceTags);

                        return $response;
                    } finally {
                        $this->diagnosticLogger->log($diagnostic, $response);
                        $this->requestCounter->count($diagnostic);
                    }
                },
                self::TRACE_CATEGORY,
            );
        } finally {
            $this->removeTraceTags($traceTags);
        }
    }

    /**
     * Decodes, authenticates, parses, validates and prices the request; any rejection on the way is the response.
     *
     * @param array<string, string> $traceTags
     */
    private function prepare(
        Request $request,
        SupportedGraphQlApiVersion $supportedVersion,
        GraphQlDeployment $deployment,
        GraphQLRequestDiagnostic $diagnostic,
        array &$traceTags,
        Context $context,
    ): PreparedGraphQLOperation|JsonResponse {
        $requestId = $diagnostic->getRequestId();
        $apiVersion = $supportedVersion->toGraphQlApiVersion();
        $diagnostic->setResolvedApiVersion($apiVersion->value);
        $this->addTraceTag($traceTags, self::TRACE_ATTRIBUTE_API_VERSION, $apiVersion->value);

        if (
            !$this->featureFlagService->isActive(PickwareGraphqlApiProdFeatureFlag::NAME)
            && !$this->supportAccessService->isApiAccessGrantedFor($context)
        ) {
            $diagnostic->setOutcome(
                GraphQLRequestDiagnostic::STATUS_API_DISABLED,
                GraphQLRequestDiagnostic::PHASE_API_DISABLED,
            );

            return $this->applySunsetHeaders($this->apiDisabledResponse($requestId), $apiVersion);
        }

        try {
            $diagnostic->setPendingErrorPhase(GraphQLRequestDiagnostic::PHASE_REQUEST_DECODE);
            $payload = $this->traceStage(
                self::SPAN_DECODE_REQUEST,
                fn(): array => $this->decodeBody($request),
            );
            $diagnostic->setOperationNameFromPayload($payload);
            $this->addTraceTag($traceTags, self::TRACE_ATTRIBUTE_OPERATION_NAME, $diagnostic->getOperationName());
            $diagnostic->setPendingErrorPhase(GraphQLRequestDiagnostic::PHASE_AUTHENTICATION);
            $executionContext = $this->traceStage(
                self::SPAN_AUTHENTICATE,
                function() use ($context, $apiVersion): GraphQLExecutionContext {
                    $this->accessScopeRegistrySync->syncIfStale($context);

                    return $this->tokenResolver->resolve($context)->withApiVersion($apiVersion);
                },
            );
            $diagnostic->setTokenContext($executionContext->integrationId, $executionContext->tokenId);
            $this->addTraceTag($traceTags, self::TRACE_ATTRIBUTE_INTEGRATION_ID, $executionContext->integrationId);
            $this->addTraceTag($traceTags, self::TRACE_ATTRIBUTE_TOKEN_ID, $executionContext->tokenId);
            $this->traceStage(
                self::SPAN_SYNC_TOKEN_ROLE,
                function() use ($executionContext, $context): void {
                    $this->tokenRoleSync->sync($executionContext->tokenId, $context);
                },
            );
            $diagnostic->clearPendingErrorPhase();
        } catch (Throwable $throwable) {
            $diagnostic->setOutcome(
                $this->classifyEarlyThrowable($throwable),
                $diagnostic->getErrorPhase() ?? GraphQLRequestDiagnostic::PHASE_UNHANDLED,
            );

            return $this->applySunsetHeaders($this->errorOnlyResponse($throwable, $requestId, $request), $apiVersion);
        }

        $variables = is_array($payload['variables'] ?? null) ? $payload['variables'] : null;
        $operationName = isset($payload['operationName']) ? (string) $payload['operationName'] : null;
        $metrics = $this->validationRulesProvider->forRequest($variables);

        // Parse upfront so we can re-use the document for both execution and
        // depth analysis (compute depth once, surface it via
        // `extensions.cost`). Syntax errors short-circuit to a structured
        // BAD_REQUEST envelope.
        try {
            $document = $this->traceStage(
                self::SPAN_PARSE,
                fn(): DocumentNode => Parser::parse((string) ($payload['query'] ?? '')),
            );
        } catch (SyntaxError $syntaxError) {
            $diagnostic->setOutcome(
                GraphQLRequestDiagnostic::STATUS_BAD_REQUEST,
                GraphQLRequestDiagnostic::PHASE_SYNTAX,
            );

            return $this->applySunsetHeaders($this->errorOnlyResponse($syntaxError, $requestId, $request), $apiVersion);
        }

        try {
            $executedOperation = $this->operationExecutor->resolveOperation($document, $operationName);
        } catch (GraphQLValidationException $exception) {
            $diagnostic->setOutcome(
                GraphQLRequestDiagnostic::STATUS_BAD_REQUEST,
                GraphQLRequestDiagnostic::PHASE_VALIDATION,
            );

            return $this->applySunsetHeaders($this->errorOnlyResponse($exception, $requestId, $request), $apiVersion);
        }

        if ($executedOperation !== null) {
            $diagnostic->setExecutedOperation($executedOperation);
        }

        if (
            $executedOperation?->operation === 'mutation'
            && !$this->featureFlagService->isActive(PickwareGraphqlMutationsProdFeatureFlag::NAME)
            && !$this->supportAccessService->isMutationAccessGrantedFor($context)
        ) {
            $diagnostic->setOutcome(
                GraphQLRequestDiagnostic::STATUS_FORBIDDEN,
                GraphQLRequestDiagnostic::PHASE_MUTATION_DISABLED,
            );

            return $this->applySunsetHeaders(
                $this->errorOnlyResponse(
                    new GraphQLForbiddenException('Mutations are disabled for this Pickware GraphQL endpoint.'),
                    $requestId,
                    $request,
                ),
                $apiVersion,
            );
        }

        // Pre-validate so we can charge the shared QueryComplexity score before execution.
        /** @var array{0: Schema, 1: list<Error>} $validation */
        $validation = $this->traceStage(
            self::SPAN_VALIDATE,
            function() use ($apiVersion, $deployment, $document, $metrics): array {
                $schema = $this->schemaProvider->schema($apiVersion, $deployment);

                $validationErrors = $this->operationExecutor->validate($schema, $document, $metrics);

                return [
                    $schema,
                    $validationErrors,
                ];
            },
        );
        [$schema, $validationErrors] = $validation;
        // A rejected variable is quoted in its validation error, so the sensitive values are known before the verdict.
        $loggableRequest = GraphQLRequestRedactor::redact($schema, $document, $variables, $operationName);
        $diagnostic->setSensitiveValues($loggableRequest['sensitiveValues']);
        if ($validationErrors !== []) {
            $diagnostic->setOutcome(
                GraphQLRequestDiagnostic::STATUS_BAD_REQUEST,
                GraphQLRequestDiagnostic::PHASE_VALIDATION,
            );

            $response = new JsonResponse([
                'data' => null,
                'errors' => $this->errorFormatter->formatErrors($validationErrors, $requestId, array_values($request->getLanguages())),
            ]);
            $response->headers->set('X-Pickware-Request-Id', $requestId);

            return $response;
        }

        // Only a validated operation is recorded, so the root fields are bounded by the schema, not by client input.
        if ($executedOperation !== null) {
            $diagnostic->setRootFieldsOf($executedOperation, $document);
        }
        $diagnostic->setLoggableRequestBody($loggableRequest['body']);
        $requestedCost = $this->operationExecutor->requestedCost($schema, $document, $executedOperation, $variables, $metrics);
        $diagnostic->setRequestedQueryCost($requestedCost);

        return new PreparedGraphQLOperation(
            request: $request,
            diagnostic: $diagnostic,
            apiVersion: $apiVersion,
            schema: $schema,
            document: $document,
            executionContext: $executionContext,
            variables: $variables,
            operationName: $operationName,
            requestedCost: $requestedCost,
        );
    }

    private function rateLimit(PreparedGraphQLOperation $operation): JsonResponse
    {
        try {
            $throttleStatus = $this->traceStage(
                self::SPAN_RATE_LIMIT,
                fn(): ThrottleStatus => $this->tokenBucketRepository->charge($operation->requestedCost),
            );
            $operation->diagnostic->setThrottleStatus($this->rateLimitResponseFactory->throttleStatusBlock($throttleStatus));
        } catch (MaxCostExceededException $exception) {
            $operation->diagnostic->setThrottleStatus($this->rateLimitResponseFactory->throttleStatusBlock($exception->status));
            $operation->diagnostic->setOutcome(
                GraphQLRequestDiagnostic::STATUS_MAX_COST_EXCEEDED,
                GraphQLRequestDiagnostic::PHASE_RATE_LIMIT,
            );
            $this->logger->info('Pickware GraphQL request rejected: cost exceeds bucket size', [
                'requestId' => $operation->diagnostic->getRequestId(),
                'requestedCost' => $exception->requestedCost,
                'maximumAvailable' => $exception->maximumAvailable,
                'integrationId' => $operation->executionContext->integrationId,
                'tokenId' => $operation->executionContext->tokenId,
            ]);

            return $this->rateLimitResponseFactory->maxCostExceeded($exception, $operation->diagnostic->getRequestId());
        } catch (ThrottledException $exception) {
            $operation->diagnostic->setThrottleStatus($this->rateLimitResponseFactory->throttleStatusBlock($exception->status));
            $operation->diagnostic->setOutcome(
                GraphQLRequestDiagnostic::STATUS_THROTTLED,
                GraphQLRequestDiagnostic::PHASE_RATE_LIMIT,
            );
            $this->logger->info('Pickware GraphQL request throttled', [
                'requestId' => $operation->diagnostic->getRequestId(),
                'requestedCost' => $exception->requestedCost,
                'currentlyAvailable' => $exception->status->currentlyAvailable,
                'restoreRate' => $exception->status->restoreRate,
                'integrationId' => $operation->executionContext->integrationId,
                'tokenId' => $operation->executionContext->tokenId,
            ]);

            return $this->rateLimitResponseFactory->throttled($exception, $operation->diagnostic->getRequestId());
        }

        $payloadOut = $this->run($operation);
        $this->attachCostExtension($payloadOut, $operation->requestedCost, $throttleStatus);
        $response = $this->respond($operation, $payloadOut);
        $this->rateLimitResponseFactory->applyRateLimitHeaders($response, $throttleStatus);

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function run(PreparedGraphQLOperation $operation): array
    {
        $payloadOut = $this->traceStage(
            self::SPAN_EXECUTE,
            fn(): array => $this->operationExecutor->executeValidated(
                $operation->schema,
                $operation->document,
                $operation->executionContext,
                $operation->variables,
                $operation->operationName,
                $operation->diagnostic->getRequestId(),
                array_values($operation->request->getLanguages()),
            ),
        );
        $hasErrors = array_key_exists('errors', $payloadOut) && $payloadOut['errors'] !== [];
        $operation->diagnostic->setOutcome(
            $hasErrors ? GraphQLRequestDiagnostic::STATUS_GRAPHQL_ERROR : GraphQLRequestDiagnostic::STATUS_SUCCESS,
            $hasErrors ? GraphQLRequestDiagnostic::PHASE_EXECUTION : null,
        );

        return $payloadOut;
    }

    /**
     * @param array<string, mixed> $payloadOut
     */
    private function respond(PreparedGraphQLOperation $operation, array $payloadOut): JsonResponse
    {
        $response = new JsonResponse($payloadOut);
        $response->headers->set('X-Pickware-Request-Id', $operation->diagnostic->getRequestId());

        return $this->applySunsetHeaders($response, $operation->apiVersion);
    }

    /**
     * @template TReturn of mixed
     *
     * @param Closure(): TReturn $callback
     * @return TReturn
     */
    private function traceStage(string $spanName, Closure $callback): mixed
    {
        return Profiler::trace($spanName, $callback, self::TRACE_CATEGORY);
    }

    /**
     * @param array<string, string> $traceTags
     */
    private function addTraceTag(array &$traceTags, string $key, ?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $traceTags[$key] = $value;
        Profiler::addTag($key, $value);
    }

    /**
     * @param array<string, string> $traceTags
     */
    private function removeTraceTags(array $traceTags): void
    {
        foreach (array_keys($traceTags) as $key) {
            Profiler::removeTag($key);
        }
    }

    private function classifyEarlyThrowable(Throwable $throwable): string
    {
        if ($throwable instanceof GraphQLValidationException) {
            return GraphQLRequestDiagnostic::STATUS_BAD_REQUEST;
        }
        if ($throwable instanceof GraphQLUnauthorizedException) {
            return GraphQLRequestDiagnostic::STATUS_UNAUTHORIZED;
        }

        return GraphQLRequestDiagnostic::STATUS_UNHANDLED;
    }

    /**
     * Attaches RFC 8594 `Sunset` plus the Pickware-specific deprecation
     * date header to the response when the request was made against a
     * {@see GraphQlApiVersion} that has entered its sunset window.
     * No-op for the floating `unstable` channel and for any dated
     * version still outside the window.
     */
    private function applySunsetHeaders(JsonResponse $response, GraphQlApiVersion $version): JsonResponse
    {
        foreach ($this->sunsetHeaderResolver->resolve($version) as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }

    /**
     * Emit only client-actionable Shopify-style cost fields, and only when execution produced a `data` field.
     *
     * @param array<string, mixed> $payloadOut
     */
    private function attachCostExtension(
        array &$payloadOut,
        int $requestedCost,
        ThrottleStatus $throttleStatus,
    ): void {
        if (!array_key_exists('data', $payloadOut) || $payloadOut['data'] === null) {
            return;
        }

        $extensions = is_array($payloadOut['extensions'] ?? null) ? $payloadOut['extensions'] : [];
        $extensions['cost'] = [
            'requestedQueryCost' => $requestedCost,
            'throttleStatus' => $this->rateLimitResponseFactory->throttleStatusBlock($throttleStatus),
        ];
        $payloadOut['extensions'] = $extensions;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeBody(Request $request): array
    {
        $raw = $request->getContent();
        if ($raw === '') {
            return [];
        }

        try {
            $decoded = Json::decodeToArray($raw);
        } catch (JsonException $exception) {
            throw new GraphQLValidationException(
                'Pickware GraphQL request body must be valid JSON: ' . $exception->getMessage(),
                previous: $exception,
            );
        }

        if (!is_array($decoded)) {
            throw new GraphQLValidationException('Pickware GraphQL request body must decode to a JSON object.');
        }

        return $decoded;
    }

    /**
     * Build a `{ data: null, errors: [...] }` response for failures
     * raised before query execution starts. Keeps HTTP 200 + the
     * `X-Pickware-Request-Id` echo so client error handling sees the
     * same envelope shape regardless of whether the error came from
     * decode / sync / auth or from a resolver.
     */
    private function errorOnlyResponse(
        Throwable $throwable,
        string $requestId,
        Request $request,
    ): JsonResponse {
        $response = new JsonResponse([
            'data' => null,
            'errors' => $this->errorFormatter->formatErrors([$throwable], $requestId, array_values($request->getLanguages())),
        ]);
        $response->headers->set('X-Pickware-Request-Id', $requestId);

        return $response;
    }

    /**
     * Surfaces a syntactically valid but unsupported `{version}` path
     * segment as a `400 Bad Request` JSON-API envelope listing the
     * currently routable versions, so SDK callers can present a useful
     * "this version was retired; please update" message instead of the
     * Symfony default 404 page.
     */
    private function unsupportedVersionResponse(string $requestedVersion, string $requestId): JsonResponse
    {
        $jsonApi = new JsonApiError([
            'status' => (string) Response::HTTP_BAD_REQUEST,
            'code' => 'PICKWARE_GRAPHQL__UNSUPPORTED_API_VERSION',
            'title' => 'Unsupported Pickware GraphQL API version',
            'detail' => sprintf(
                'GraphQL API version "%s" is not supported. Supported versions: %s.',
                $requestedVersion,
                implode(', ', SupportedGraphQlApiVersion::allAsStrings()),
            ),
            'meta' => [
                'requestedVersion' => $requestedVersion,
                'supportedVersions' => SupportedGraphQlApiVersion::allAsStrings(),
            ],
        ]);

        $response = $jsonApi->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        $response->headers->set('X-Pickware-Request-Id', $requestId);

        return $response;
    }

    /**
     * The prod API flag is off: shut the endpoint down with HTTP 402
     * (Payment Required) so callers can distinguish "feature locked"
     * from auth failures (401) or validation errors (400). The body
     * stays JSON so SDKs that expect the standard JSON-API error shape
     * can still parse it.
     */
    private function apiDisabledResponse(string $requestId): JsonResponse
    {
        $jsonApi = new JsonApiError([
            'status' => (string) Response::HTTP_PAYMENT_REQUIRED,
            'code' => 'PICKWARE_GRAPHQL__API_DISABLED',
            'title' => 'Pickware GraphQL is not enabled',
            'detail' => 'The Pickware GraphQL endpoint is currently disabled. Please upgrade your plan to access it.',
        ]);

        $response = $jsonApi->toJsonApiErrorResponse(Response::HTTP_PAYMENT_REQUIRED);
        $response->headers->set('X-Pickware-Request-Id', $requestId);

        return $response;
    }
}
