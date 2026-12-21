<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ApiErrorHandlingBundle\ExceptionClassification;

use Monolog\Level;
use Pickware\ApiErrorHandlingBundle\Logging\ThrowableAttributeReader;
use Pickware\DalBundle\EntityWriteValidationEventDispatcher;
use Pickware\DalBundle\WriteValidationError;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;
use Symfony\Component\HttpKernel\Attribute\WithLogLevel;
use Throwable;

class JsonApiExceptionClassifier
{
    public function __construct(
        private readonly ThrowableAttributeReader $throwableAttributeReader,
    ) {}

    /**
     * @return JsonApiExceptionClassification|null null when the throwable does not describe itself as JSON:API errors
     */
    public function classify(Throwable $throwable, JsonApiExceptionBoundaryPolicy $policy): ?JsonApiExceptionClassification
    {
        if ($throwable instanceof JsonApiErrorSerializable) {
            $errors = new JsonApiErrors([$throwable->serializeToJsonApiError()]);
        } elseif ($throwable instanceof JsonApiErrorsSerializable) {
            $errors = $throwable->serializeToJsonApiErrors();
        } else {
            return null;
        }
        if ($throwable instanceof WriteValidationError) {
            $this->applyDefaultWriteValidationErrorCode($errors);
        }
        $status = $this->getStatus($throwable, $policy);

        return new JsonApiExceptionClassification($errors, $status, $this->getLogLevel($throwable, $status));
    }

    // The administration's entity repositories run into a JS error on a write error that carries no code.
    private function applyDefaultWriteValidationErrorCode(JsonApiErrors $errors): void
    {
        foreach ($errors->getErrors() as $error) {
            if ($error->getCode() === null) {
                $error->setCode(EntityWriteValidationEventDispatcher::ENTITY_WRITE_VALIDATION_ERROR_CODE);
            }
        }
    }

    // A validation exception split off a domain exception inherits its `WithHttpStatus`, so only the author decides.
    private function getStatus(Throwable $throwable, JsonApiExceptionBoundaryPolicy $policy): int
    {
        if ($throwable instanceof WriteValidationError) {
            return $policy->isWriteAuthoredByClient() ? Response::HTTP_BAD_REQUEST : Response::HTTP_INTERNAL_SERVER_ERROR;
        }

        $withHttpStatus = $this->throwableAttributeReader->getAttribute($throwable, WithHttpStatus::class);

        return $withHttpStatus->statusCode ?? $policy->getStatusWithoutHttpStatusAttribute();
    }

    private function getLogLevel(Throwable $throwable, int $status): ?Level
    {
        if ($status < Response::HTTP_INTERNAL_SERVER_ERROR) {
            return null;
        }
        $withLogLevel = $this->throwableAttributeReader->getAttribute($throwable, WithLogLevel::class);

        return $withLogLevel ? Level::fromName($withLogLevel->level) : Level::Error;
    }
}
