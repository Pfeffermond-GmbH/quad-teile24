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
 * Resolved capability set for one GraphQL API token. Built from persisted
 * `pickware_graphql_api_token_access_scope` rows when a request is
 * authenticated and stored on
 * `Pickware\GraphqlBundle\Execution\GraphQLExecutionContext`.
 *
 * Each entry stores the highest level granted for a given technical name;
 * `hasRead()` returns `true` for both `Read` and `Write` assignments while
 * `hasWrite()` requires `Write`.
 */
#[Exclude]
final readonly class GraphQLAccessScopeSet
{
    /**
     * @var array<string, AccessLevel>
     */
    private array $levelsByTechnicalName;

    /**
     * @param array<string, AccessLevel> $levelsByTechnicalName
     */
    public function __construct(array $levelsByTechnicalName)
    {
        foreach ($levelsByTechnicalName as $technicalName => $level) {
            if (!is_string($technicalName) || $technicalName === '') {
                throw new InvalidArgumentException('GraphQL access scope set keys must be non-empty technical names.');
            }
            if (!$level instanceof AccessLevel) {
                throw new InvalidArgumentException('GraphQL access scope set values must be AccessLevel instances.');
            }
        }

        $this->levelsByTechnicalName = $levelsByTechnicalName;
    }

    /**
     * Empty set; used for tokens without any assigned scopes (introspection
     * still works, but every protected field resolution fails).
     */
    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * Convenience factory for sets built from external capability strings
     * (`supplier_orders:read`, …). Duplicate technical names take the
     * highest level supplied.
     *
     * @param iterable<GraphQLAccessCapability|string> $capabilities
     */
    public static function fromCapabilities(iterable $capabilities): self
    {
        $levels = [];
        foreach ($capabilities as $capability) {
            $resolved = $capability instanceof GraphQLAccessCapability ? $capability : GraphQLAccessCapability::fromString($capability);

            $existing = $levels[$resolved->technicalName] ?? null;
            $levels[$resolved->technicalName] = self::highestLevel($existing, $resolved->level);
        }

        return new self($levels);
    }

    public function hasRead(string $technicalName): bool
    {
        return isset($this->levelsByTechnicalName[$technicalName]);
    }

    public function hasWrite(string $technicalName): bool
    {
        $level = $this->levelsByTechnicalName[$technicalName] ?? null;

        return $level !== null && $level->satisfies(AccessLevel::Write);
    }

    public function levelFor(string $technicalName): ?AccessLevel
    {
        return $this->levelsByTechnicalName[$technicalName] ?? null;
    }

    /**
     * @return list<GraphQLAccessCapability>
     */
    public function capabilities(): array
    {
        $capabilities = [];
        foreach ($this->levelsByTechnicalName as $technicalName => $level) {
            $capabilities[] = new GraphQLAccessCapability($technicalName, $level);
        }

        return $capabilities;
    }

    public function isEmpty(): bool
    {
        return $this->levelsByTechnicalName === [];
    }

    private static function highestLevel(?AccessLevel $existing, AccessLevel $candidate): AccessLevel
    {
        if ($existing === null) {
            return $candidate;
        }

        return $candidate->satisfies(AccessLevel::Write) || $existing->satisfies(AccessLevel::Write) ? AccessLevel::Write : AccessLevel::Read;
    }
}
