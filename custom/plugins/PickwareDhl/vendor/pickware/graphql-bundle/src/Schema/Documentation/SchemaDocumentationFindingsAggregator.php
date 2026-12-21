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

use Pickware\GraphqlBundle\Mutation\Input\InputObjectTypeRegistry;
use Pickware\GraphqlBundle\Mutation\MutationFieldFactory;
use Pickware\GraphqlBundle\Schema\EntityTypeBuilder;
use Pickware\GraphqlBundle\Schema\EnumTypeRegistry;
use Pickware\GraphqlBundle\Schema\SchemaBuilder;

/**
 * Mutable collector shared by the various builders
 * ({@see EntityTypeBuilder},
 * {@see EnumTypeRegistry},
 * {@see MutationFieldFactory},
 * {@see InputObjectTypeRegistry})
 * during a single schema-build walk. Findings are aggregated and
 * surfaced as a single {@see SchemaDocumentationException} by
 * {@see SchemaBuilder::build()} once the walk completes.
 *
 * Registered as an autowired singleton service. The schema builder calls
 * {@see reset()} at the start of every build so per-build state never
 * leaks across rebuilds. Not thread-safe (PHP-FPM is single-threaded per
 * request and schema builds are not concurrent).
 *
 * The immutable snapshot of the aggregator's contents is returned as a
 * {@see SchemaDocumentationFindings} DTO so consumers (typically the
 * exception) cannot mutate state once the walk is done.
 */
final class SchemaDocumentationFindingsAggregator
{
    /** @var list<string> */
    private array $findings = [];

    public function reset(): void
    {
        $this->findings = [];
    }

    public function add(string $finding): void
    {
        $this->findings[] = $finding;
    }

    public function isEmpty(): bool
    {
        return $this->findings === [];
    }

    /**
     * Sort findings alphabetically so the rendered exception message is
     * stable across runs (the order in which the schema-build walk
     * visits types depends on Symfony's autoconfiguration / DI tag
     * collection order, which is not load-bearing).
     */
    public function snapshot(): SchemaDocumentationFindings
    {
        $sorted = $this->findings;
        sort($sorted);

        return new SchemaDocumentationFindings($sorted);
    }
}
