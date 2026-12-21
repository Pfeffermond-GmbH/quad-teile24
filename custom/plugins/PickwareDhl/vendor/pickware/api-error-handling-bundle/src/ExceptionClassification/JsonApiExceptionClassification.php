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
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Psr\Log\LoggerInterface;

class JsonApiExceptionClassification
{
    public function __construct(
        private readonly JsonApiErrors $errors,
        private readonly int $status,
        private readonly ?Level $logLevel,
    ) {}

    public function getErrors(): JsonApiErrors
    {
        return $this->errors;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    /**
     * @return Level|null null when the exception must not be logged
     */
    public function getLogLevel(): ?Level
    {
        return $this->logLevel;
    }

    /**
     * @param array<string, mixed> $context
     */
    public function log(LoggerInterface $logger, string $message, array $context): void
    {
        if ($this->logLevel === null) {
            return;
        }

        $logger->log($this->logLevel->toPsrLogLevel(), $message, [
            ...$context,
            ...$this->getJsonApiErrorMetaLogContext(),
        ]);
    }

    /**
     * Merged into one flat entry because Sentry serializes log context only three levels deep.
     *
     * @return array{jsonApiErrorMeta?: array<string, mixed>}
     */
    private function getJsonApiErrorMetaLogContext(): array
    {
        $meta = [];
        foreach ($this->errors->getErrors() as $error) {
            $meta = [
                ...$meta,
                ...($error->getMeta() ?? []),
            ];
        }
        // The localized texts only repeat the message that the log entry already carries.
        unset($meta[LocalizableJsonApiError::META_PROPERTY_NAME]);

        return $meta === [] ? [] : ['jsonApiErrorMeta' => $meta];
    }
}
