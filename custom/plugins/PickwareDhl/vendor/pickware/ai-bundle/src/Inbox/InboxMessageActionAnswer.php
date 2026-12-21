<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox;

use DateTimeInterface;
use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class InboxMessageActionAnswer implements JsonSerializable
{
    public function __construct(
        // Null when the answer was given but amounted to no action, which leaves the message open.
        private ?DateTimeInterface $performedAt,
        // What a handler's answer came to; an answer handed to an agent comes to nothing the operator can see yet.
        private ?JsonSerializable $result,
    ) {}

    public function getPerformedAt(): ?DateTimeInterface
    {
        return $this->performedAt;
    }

    public function getResult(): ?JsonSerializable
    {
        return $this->result;
    }

    /**
     * @return array{performedAt: string|null, result: JsonSerializable|null}
     */
    public function jsonSerialize(): array
    {
        return [
            'performedAt' => $this->performedAt?->format(DateTimeInterface::ATOM),
            'result' => $this->result,
        ];
    }
}
