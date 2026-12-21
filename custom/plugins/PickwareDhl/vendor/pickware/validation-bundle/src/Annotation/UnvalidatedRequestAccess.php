<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ValidationBundle\Annotation;

use Attribute;

/**
 * The reason names the safeguard a protocol-dictated action relies on, see docs/agents/controller-input-validation.md.
 */
#[Attribute(Attribute::TARGET_METHOD)]
class UnvalidatedRequestAccess
{
    public function __construct(public readonly string $reason) {}
}
