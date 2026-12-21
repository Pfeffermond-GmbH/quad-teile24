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
 * Immutable snapshot of every documentation finding recorded during one
 * schema-build walk. Returned by
 * {@see SchemaDocumentationFindingsAggregator::snapshot()} and consumed
 * by {@see SchemaDocumentationException} to render the aggregated
 * message.
 */
#[Exclude]
final readonly class SchemaDocumentationFindings
{
    /**
     * @param list<string> $messages Sorted alphabetically by the
     *        aggregator so the rendered exception is stable.
     */
    public function __construct(public array $messages) {}

    public function isEmpty(): bool
    {
        return $this->messages === [];
    }

    public function count(): int
    {
        return count($this->messages);
    }
}
