<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation\Input;

use Attribute;
use Pickware\GraphqlBundle\Mutation\MutationFieldFactory;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Declares the item class for an `array` parameter that should map to
 * a list of values in GraphQL. Used by both
 * {@see InputObjectTypeRegistry} (when reflecting input-object DTOs)
 * and {@see MutationFieldFactory}
 * (when reflecting mutation method parameters).
 *
 * The bundle deliberately does not parse PHPDoc `@param list<X> $foo`
 * because PHPDoc parsers carry their own quirks; an explicit attribute
 * is unambiguous and cheap.
 *
 * Example:
 *
 * ```php
 * final readonly class CreateOrderInput implements GraphQLInputObject
 * {
 *     public function __construct(
 *         public string $customerId,
 *         #[ArrayOf(OrderLineInput::class)]
 *         public array $lines,
 *     ) {}
 * }
 * ```
 */
#[Exclude]
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
final class ArrayOf
{
    /**
     * @param class-string|'string' $itemClass The class of each list element.
     *                                         Must implement {@see GraphQLInputObject},
     *                                         be a backed enum, or be a supported
     *                                         scalar / DateTime class. The literal
     *                                         `'string'` is accepted for ID lists
     *                                         when the parameter also carries
     *                                         `#[GraphQLId]`.
     */
    public function __construct(public readonly string $itemClass) {}
}
