<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Error;

use GraphQL\Error\Error;
use GraphQL\Error\FormattedError;
use Pickware\ApiErrorHandlingBundle\ExceptionClassification\JsonApiExceptionBoundaryPolicy;
use Pickware\ApiErrorHandlingBundle\ExceptionClassification\JsonApiExceptionClassification;
use Pickware\ApiErrorHandlingBundle\ExceptionClassification\JsonApiExceptionClassifier;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Write\FieldException\WriteFieldException;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Wire-formats the `errors[]` array of every GraphQL response, see the "Error model" section of the bundle's README.
 */
final readonly class GraphQLErrorFormatter
{
    public function __construct(
        private LoggerInterface $logger,
        private DalExceptionTranslator $dalExceptionTranslator,
        private JsonApiExceptionClassifier $jsonApiExceptionClassifier,
    ) {}

    /**
     * @deprecated will be removed in 2.0.0, use formatErrors() instead
     *
     * @return array<string, mixed>
     */
    public function format(Throwable $throwable, string $requestId): array
    {
        return $this->formatErrors([$throwable], $requestId, [])[0];
    }

    /**
     * @param array<Throwable> $throwables
     * @param list<string> $locales ordered by preference, English is the fallback
     * @return list<array<string, mixed>>
     */
    public function formatErrors(array $throwables, string $requestId, array $locales): array
    {
        return array_merge(...array_map(
            fn(Throwable $throwable): array => $this->formatThrowable($throwable, $requestId, $locales),
            array_values($throwables),
        ));
    }

    /**
     * @param list<string> $locales
     * @return list<array<string, mixed>>
     */
    private function formatThrowable(Throwable $throwable, string $requestId, array $locales): array
    {
        // Webonyx hands over a bare Throwable in rare cases such as the cost analyzer tripping mid-execution.
        $error = $throwable instanceof Error ? $throwable : new Error($throwable->getMessage(), previous: $throwable);
        $base = FormattedError::createFromException($error);
        $previous = $error->getPrevious();

        if ($previous instanceof ClientFacingException) {
            return [$this->formatClientFacing($base, $previous, $requestId)];
        }

        // Without a wrapped exception, the error is one of webonyx' own client-safe errors (parse, validation, …).
        if ($previous === null) {
            return [$this->formatBadRequest($base)];
        }

        $formatted = $this->formatKnownCause($base, $previous, $requestId, $locales);
        if ($formatted !== null) {
            return $formatted;
        }

        // Variable coercion wraps a client-safe cause such as a CoercionError, a resolver bug never does.
        if ($error->isClientSafe()) {
            return [$this->formatBadRequest($base)];
        }

        $this->logger->error('Pickware GraphQL: unhandled internal error.', [
            'exception' => $previous,
            'requestId' => $requestId,
        ]);

        return [$this->formatInternal($base, $requestId)];
    }

    /**
     * @param array<string, mixed> $base
     * @param list<string> $locales
     * @return list<array<string, mixed>>|null null when no exception in the cause's `previous` chain is known
     */
    private function formatKnownCause(array $base, Throwable $cause, string $requestId, array $locales): ?array
    {
        $policy = new JsonApiExceptionBoundaryPolicy(
            writeAuthoredByClient: true,
            statusWithoutHttpStatusAttribute: Response::HTTP_BAD_REQUEST,
        );
        for ($current = $cause; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof WriteException) {
                return $this->formatWriteException($base, $current, $requestId, $locales);
            }
            $translated = $this->dalExceptionTranslator->translate($current);
            if ($translated !== null) {
                return [$this->formatClientFacing($base, $translated, $requestId)];
            }
            $classification = $this->jsonApiExceptionClassifier->classify($current, $policy);
            if ($classification !== null) {
                return $this->formatJsonApiException($base, $cause, $classification, $requestId, $locales);
            }
            // The DAL encodes the primary keys of a write before it starts collecting failures in a WriteException.
            if ($current instanceof WriteFieldException) {
                return $this->formatShopwareException($base, $current, $requestId);
            }
        }

        return null;
    }

    /**
     * The DAL collects every failure of a write in one WriteException, outside of the `previous` chain.
     *
     * @param array<string, mixed> $base
     * @param list<string> $locales
     * @return list<array<string, mixed>>
     */
    private function formatWriteException(array $base, WriteException $writeException, string $requestId, array $locales): array
    {
        return array_merge(...array_map(
            fn(Throwable $failure): array => $this->formatWriteFailure($base, $failure, $requestId, $locales),
            $writeException->getExceptions(),
        ));
    }

    /**
     * @param array<string, mixed> $base
     * @param list<string> $locales
     * @return list<array<string, mixed>>
     */
    private function formatWriteFailure(array $base, Throwable $failure, string $requestId, array $locales): array
    {
        return $this->formatKnownCause($base, $failure, $requestId, $locales) ?? $this->formatShopwareException($base, $failure, $requestId);
    }

    /**
     * @param array<string, mixed> $base
     * @return list<array<string, mixed>>
     */
    private function formatShopwareException(array $base, Throwable $failure, string $requestId): array
    {
        return array_map(
            function(JsonApiError $error) use ($base, $failure, $requestId): array {
                $code = $this->getCode((int) ($error->getStatus() ?? Response::HTTP_INTERNAL_SERVER_ERROR));
                if ($code === null) {
                    $this->logger->error('Pickware GraphQL: write failed with an internal error.', [
                        'exception' => $failure,
                        'requestId' => $requestId,
                    ]);

                    return $this->formatInternal($base, $requestId);
                }

                return $this->withMessageAndExtensions(
                    $base,
                    $error->getDetail() ?? $error->getTitle() ?? 'Error',
                    [
                        'code' => $code,
                        'requestId' => $requestId,
                    ],
                );
            },
            array_values(JsonApiErrors::fromThrowable($failure)->getErrors()),
        );
    }

    /**
     * @param array<string, mixed> $base
     * @param list<string> $locales
     * @return list<array<string, mixed>>
     */
    private function formatJsonApiException(
        array $base,
        Throwable $exception,
        JsonApiExceptionClassification $classification,
        string $requestId,
        array $locales,
    ): array {
        $classification->log($this->logger, 'Pickware GraphQL: JSON:API exception answered as a server error.', [
            'exception' => $exception,
            'requestId' => $requestId,
        ]);

        $code = $this->getCode($classification->getStatus());
        if ($code === null) {
            return [$this->formatInternal($base, $requestId)];
        }

        return array_map(
            fn(JsonApiError $error): array => $this->withMessageAndExtensions(
                $base,
                $error->getDetail() ?? $error->getTitle() ?? 'Error',
                [
                    'code' => $code,
                    'requestId' => $requestId,
                ],
            ),
            $classification->getErrors()->localize($locales)->getErrors(),
        );
    }

    /**
     * @return string|null null for a server error, which the client only sees as `INTERNAL`
     */
    private function getCode(int $status): ?string
    {
        return match ($status) {
            Response::HTTP_UNAUTHORIZED => GraphQLUnauthorizedException::CODE,
            Response::HTTP_FORBIDDEN => GraphQLForbiddenException::CODE,
            Response::HTTP_NOT_FOUND => EntityNotFoundException::CODE,
            Response::HTTP_CONFLICT => ConflictException::CODE,
            Response::HTTP_SERVICE_UNAVAILABLE => UpstreamUnavailableException::CODE,
            default => $status < Response::HTTP_INTERNAL_SERVER_ERROR ? GraphQLValidationException::CODE : null,
        };
    }

    /**
     * @param array<string, mixed> $base
     * @return array<string, mixed>
     */
    private function formatBadRequest(array $base): array
    {
        $base['extensions'] = $this->mergeExtensions($base['extensions'] ?? null, [
            'code' => GraphQLValidationException::CODE,
        ]);

        return $base;
    }

    /**
     * @param array<string, mixed> $base
     * @return array<string, mixed>
     */
    private function formatClientFacing(array $base, ClientFacingException $exception, string $requestId): array
    {
        return $this->withMessageAndExtensions(
            $base,
            $exception->getMessage(),
            [
                ...$exception->extensions(),
                'code' => $exception->code(),
                'requestId' => $requestId,
            ],
        );
    }

    /**
     * @param array<string, mixed> $base
     * @return array<string, mixed>
     */
    private function formatInternal(array $base, string $requestId): array
    {
        return $this->withMessageAndExtensions(
            $base,
            'Internal server error.',
            [
                'code' => 'INTERNAL',
                'requestId' => $requestId,
            ],
        );
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $extensions
     * @return array<string, mixed>
     */
    private function withMessageAndExtensions(array $base, string $message, array $extensions): array
    {
        $base['message'] = $message;
        $base['extensions'] = $this->mergeExtensions($base['extensions'] ?? null, $extensions);

        return $base;
    }

    /**
     * @param array<string, mixed> $additions
     * @return array<string, mixed>
     */
    private function mergeExtensions(mixed $existing, array $additions): array
    {
        return [
            ...(is_array($existing) ? $existing : []),
            ...$additions,
        ];
    }
}
