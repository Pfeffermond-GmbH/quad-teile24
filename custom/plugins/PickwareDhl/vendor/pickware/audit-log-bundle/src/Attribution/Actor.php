<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Attribution;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class Actor
{
    public const TYPE_USER = 'user';
    public const TYPE_INTEGRATION = 'integration';
    public const TYPE_SYSTEM = 'system';

    public function __construct(
        private readonly string $type,
        private readonly ?string $id,
    ) {}

    public static function user(string $userId): self
    {
        return new self(self::TYPE_USER, $userId);
    }

    public static function integration(string $integrationId): self
    {
        return new self(self::TYPE_INTEGRATION, $integrationId);
    }

    public static function system(): self
    {
        return new self(self::TYPE_SYSTEM, null);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getId(): ?string
    {
        return $this->id;
    }
}
