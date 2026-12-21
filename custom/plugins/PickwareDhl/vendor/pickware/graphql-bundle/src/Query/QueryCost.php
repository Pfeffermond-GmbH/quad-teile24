<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Query;

use LogicException;
use Pickware\GraphqlBundle\Schema\FieldComplexity;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use TheCodingMachine\GraphQLite\Annotations\Cost;

/**
 * The complexity of a field that a {@see QueryController} computes: its own `#[Cost]` plus the complexity of the
 * selected fields, multiplied by the `int` arguments that the cost names as `multipliers`, such as the page size
 * `first`, as in GraphQLite. Without any of them, `defaultMultiplier` applies.
 */
#[Exclude]
final readonly class QueryCost
{
    public const MAX_FIELD_COMPLEXITY = FieldComplexity::MAX;

    /**
     * @param list<string> $multipliers
     */
    private function __construct(
        private int $ownCost,
        private array $multipliers,
        private ?int $defaultMultiplier,
    ) {}

    public static function fromCost(Cost $cost, ReflectionMethod $method, string $coordinate): self
    {
        $multipliers = $cost->multipliers;
        foreach ($multipliers as $multiplier) {
            $parameter = array_values(array_filter(
                $method->getParameters(),
                static fn(ReflectionParameter $parameter): bool => $parameter->name === $multiplier,
            ))[0] ?? null;
            $type = $parameter?->getType();
            if (!$type instanceof ReflectionNamedType || $type->getName() !== 'int') {
                throw new LogicException(sprintf(
                    '%s: the #[Cost] multiplier "%s" has to name an int argument.',
                    $coordinate,
                    $multiplier,
                ));
            }
        }

        return new self($cost->complexity, array_values($multipliers), $cost->defaultMultiplier);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function __invoke(int $childrenComplexity, array $arguments): int
    {
        $complexity = FieldComplexity::add($childrenComplexity, $this->ownCost);
        $multiplied = false;
        foreach ($this->multipliers as $multiplier) {
            if (is_int($arguments[$multiplier] ?? null)) {
                $complexity = FieldComplexity::multiply($complexity, $arguments[$multiplier]);
                $multiplied = true;
            }
        }
        if (!$multiplied && $this->defaultMultiplier !== null) {
            $complexity = FieldComplexity::multiply($complexity, $this->defaultMultiplier);
        }

        return $complexity;
    }
}
