<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Runtime;

use RuntimeException;

class AgentRuntimeUnavailableException extends RuntimeException
{
    private bool $isRejection = false;
    private bool $isIdentityRejection = false;
    private ?string $reportedReason = null;
    private ?int $retryAfterInSeconds = null;

    /**
     * @param string|null $reportedReason The reason the runtime gave, or null when it gave none
     */
    public static function rejectedByTheRuntime(string $message, ?string $reportedReason = null): self
    {
        $exception = new self($message);
        $exception->isRejection = true;
        $exception->reportedReason = $reportedReason;

        return $exception;
    }

    /**
     * The runtime did not recognise this shop. Unlike every other rejection this one is about the
     * shop rather than the request, so the shop has to publish its configuration again before any
     * request of it can be accepted.
     */
    public static function rejectedThisShopsIdentity(string $message): self
    {
        $exception = self::rejectedByTheRuntime($message);
        $exception->isIdentityRejection = true;

        return $exception;
    }

    public static function askedToRetryLater(string $message, int $retryAfterInSeconds): self
    {
        $exception = new self($message);
        $exception->retryAfterInSeconds = $retryAfterInSeconds;

        return $exception;
    }

    /**
     * The runtime answered and refused the request itself, so sending it again cannot change the answer.
     */
    public function isRejection(): bool
    {
        return $this->isRejection;
    }

    public function isIdentityRejection(): bool
    {
        return $this->isIdentityRejection;
    }

    public function getReportedReason(): ?string
    {
        return $this->reportedReason;
    }

    /**
     * @return int|null How many seconds the runtime asked to wait before the request is sent again, or null when it did not ask
     */
    public function getRetryAfterInSeconds(): ?int
    {
        return $this->retryAfterInSeconds;
    }
}
