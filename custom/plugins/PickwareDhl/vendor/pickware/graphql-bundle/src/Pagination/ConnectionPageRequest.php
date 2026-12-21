<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Pagination;

use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Validated `(first, after)` argument pair for a generated Relay
 * Connection field.
 *
 * Contract:
 *  - default `first`: 10,
 *  - max `first`: 500,
 *  - reject `first < 1` and `first > 500` (do not silently clamp),
 *  - `after` is opaque — decoding/validation lives in the keyset codec.
 *
 * Construction is funnelled through {@see fromArguments()} so the
 * validation invariants always hold.
 */
#[Exclude]
final readonly class ConnectionPageRequest
{
    public const DEFAULT_PAGE_SIZE = 10;
    public const MAX_PAGE_SIZE = 500;

    private function __construct(
        public int $first,
        public ?string $after,
    ) {}

    /**
     * @param array{first?: int|null, after?: string|null} $arguments
     */
    public static function fromArguments(array $arguments): self
    {
        $first = $arguments['first'] ?? self::DEFAULT_PAGE_SIZE;
        if ($first < 1) {
            throw new GraphQLValidationException(
                sprintf(
                    'Connection argument `first` must be at least 1, got %d.',
                    $first,
                ),
                ['argument' => 'first'],
            );
        }
        if ($first > self::MAX_PAGE_SIZE) {
            throw new GraphQLValidationException(
                sprintf(
                    'Connection argument `first` must be at most %d, got %d.',
                    self::MAX_PAGE_SIZE,
                    $first,
                ),
                ['argument' => 'first'],
            );
        }

        $after = $arguments['after'] ?? null;
        if ($after === '') {
            $after = null;
        }

        return new self($first, $after);
    }
}
