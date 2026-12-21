<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\AccessScope;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Public capability string emitted by the `@requiresScopes` schema directive
 * and consumed by token authorization. Combines a {@see GraphQLAccessScope}
 * technical name with one {@see AccessLevel}, formatted as
 * `<technical_name>:<level>` (`supplier_orders:read`,
 * `supplier_orders:write`, …).
 *
 * Capabilities are derived from {@see GraphQLAccessScope} declarations at
 * schema build / cache compile time. The runtime authorization wrapper only
 * compares normalized capability strings; it never touches the originating
 * scope class again.
 */
#[Exclude]
final readonly class GraphQLAccessCapability
{
    public function __construct(
        public string $technicalName,
        public AccessLevel $level,
    ) {
        if ($technicalName === '') {
            throw new InvalidArgumentException('GraphQL access capability technical name must not be empty.');
        }
    }

    public static function fromString(string $capability): self
    {
        $parts = explode(':', $capability);
        if (count($parts) !== 2) {
            throw new InvalidArgumentException(sprintf(
                'Invalid GraphQL access capability "%s": expected "<technical_name>:<level>".',
                $capability,
            ));
        }

        [$technicalName, $level] = $parts;
        $accessLevel = AccessLevel::tryFrom($level);
        if ($accessLevel === null) {
            throw new InvalidArgumentException(sprintf(
                'Invalid GraphQL access capability level "%s" in "%s": expected "read" or "write".',
                $level,
                $capability,
            ));
        }

        return new self($technicalName, $accessLevel);
    }

    public function toString(): string
    {
        return $this->technicalName . ':' . $this->level->value;
    }
}
