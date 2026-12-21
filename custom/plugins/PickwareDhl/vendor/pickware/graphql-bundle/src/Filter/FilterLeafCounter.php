<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Filter;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Mutable accumulator used by {@see FilterInputToCriteriaTranslator} to
 * enforce the leaf-count cap. Lives in its own class so we do not
 * have to thread `int &` references through the recursion (which PHPStan
 * disallows for closures and which makes call sites awkward).
 */
#[Exclude]
final class FilterLeafCounter
{
    private int $count = 0;

    public function __construct(
        private readonly int $max,
    ) {}

    public function bump(): void
    {
        $this->count++;
        if ($this->count > $this->max) {
            throw new FilterValidationException(sprintf('Filter input exceeds the maximum of %d leaf clauses.', $this->max));
        }
    }
}
