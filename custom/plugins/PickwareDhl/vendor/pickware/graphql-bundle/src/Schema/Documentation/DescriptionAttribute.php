<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Documentation;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Immutable result of {@see DescriptionResolver::read()}: the kind of
 * read (`Attribute`, `Absent`, `Duplicate`) and — for `Attribute` —
 * the verbatim description value (string or `null` for the explicit
 * opt-out).
 */
#[Exclude]
final readonly class DescriptionAttribute
{
    public function __construct(
        public DescriptionAttributeKind $kind,
        public ?string $description = null,
    ) {}

    public static function attribute(?string $description): self
    {
        return new self(DescriptionAttributeKind::Attribute, $description);
    }

    public static function absent(): self
    {
        return new self(DescriptionAttributeKind::Absent);
    }

    public static function duplicate(): self
    {
        return new self(DescriptionAttributeKind::Duplicate);
    }
}
