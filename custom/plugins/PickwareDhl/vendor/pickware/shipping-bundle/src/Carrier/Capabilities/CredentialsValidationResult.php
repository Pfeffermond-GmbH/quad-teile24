<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier\Capabilities;

use JsonSerializable;

class CredentialsValidationResult implements JsonSerializable
{
    private function __construct(
        private readonly CredentialsValidationStatus $status,
        private readonly ?string $reason,
    ) {}

    public static function valid(): self
    {
        return new self(CredentialsValidationStatus::Valid, null);
    }

    /**
     * @param string|null $reason the carrier's explanation, if it gives one
     */
    public static function invalid(?string $reason = null): self
    {
        return new self(CredentialsValidationStatus::Invalid, $reason);
    }

    /**
     * The carrier's API could not be reached, so the credentials could be valid or not.
     */
    public static function carrierUnavailable(?string $reason): self
    {
        return new self(CredentialsValidationStatus::CarrierUnavailable, $reason);
    }

    public function getStatus(): CredentialsValidationStatus
    {
        return $this->status;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    /**
     * @return array{status: string, reason: string|null}
     */
    public function jsonSerialize(): array
    {
        return [
            'status' => $this->status->value,
            'reason' => $this->reason,
        ];
    }
}
