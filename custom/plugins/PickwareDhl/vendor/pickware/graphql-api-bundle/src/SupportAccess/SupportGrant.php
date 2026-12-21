<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\SupportAccess;

use DateTimeImmutable;
use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final readonly class SupportGrant
{
    public function __construct(
        private string $id,
        private string $shopUrl,
        private DateTimeImmutable $issuedAt,
        private DateTimeImmutable $expiresAt,
        private AccessLevel $accessLevel,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getShopUrl(): string
    {
        return $this->shopUrl;
    }

    public function getIssuedAt(): DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getAccessLevel(): AccessLevel
    {
        return $this->accessLevel;
    }
}
