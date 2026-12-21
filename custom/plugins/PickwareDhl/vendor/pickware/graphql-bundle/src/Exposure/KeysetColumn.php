<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Exposure;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * One column inside a {@see KeysetSpec}.
 */
#[Exclude]
final class KeysetColumn
{
    public function __construct(
        public readonly string $field,
        public readonly KeysetDirection $direction,
    ) {}

    /**
     * @param array{field: string, direction: KeysetDirection} $state
     */
    public static function __set_state(array $state): self
    {
        return new self($state['field'], $state['direction']);
    }
}
