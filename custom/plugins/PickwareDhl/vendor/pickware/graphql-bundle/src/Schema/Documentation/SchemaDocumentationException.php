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

use Pickware\GraphqlBundle\Schema\SchemaBuilder;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Thrown by {@see SchemaBuilder::build()}
 * when the schema-build walk finds any missing, stale, or conflicting
 * description. Carries every finding in one aggregated message so a
 * single rebuild surfaces the full backlog instead of leading the
 * author through one fix per CI cycle.
 *
 * Findings are grouped by surface (entity types, fields, mutations,
 * mutation arguments, input types, input fields, enums, enum cases) and,
 * within each group, ordered by the GraphQL type / field name so the
 * output stays stable across runs and diffs.
 */
#[Exclude]
final class SchemaDocumentationException extends RuntimeException
{
    public function __construct(public readonly SchemaDocumentationFindings $findings)
    {
        parent::__construct(self::renderMessage($findings));
    }

    private static function renderMessage(SchemaDocumentationFindings $findings): string
    {
        if ($findings->isEmpty()) {
            return 'Schema documentation check failed but no findings were recorded.';
        }

        return sprintf(
            "GraphQL schema documentation check failed with %d finding%s:\n\n  - %s",
            $findings->count(),
            $findings->count() === 1 ? '' : 's',
            implode("\n  - ", $findings->messages),
        );
    }
}
