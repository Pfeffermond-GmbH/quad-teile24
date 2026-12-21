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

use Pickware\GraphqlBundle\Error\AbstractClientFacingException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Thrown by {@see FilterInputToCriteriaTranslator} when the client-supplied
 * filter input violates the depth or leaf-count safety caps.
 *
 * Surfaces as `BAD_REQUEST` on the wire so callers can distinguish
 * it from a server-side error.
 */
#[Exclude]
final class FilterValidationException extends AbstractClientFacingException
{
    public const CODE = 'BAD_REQUEST';
}
