<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Error;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Thrown when a service the resolver depends on did not answer, so the request failed for a reason the client can
 * neither fix nor learn anything from beyond "retry later". Unlike `INTERNAL` the message reaches the client,
 * because naming the unreachable dependency is what makes the retry advice actionable.
 *
 * Surfaces to the client as `extensions.code = "UPSTREAM_UNAVAILABLE"`.
 */
#[Exclude]
final class UpstreamUnavailableException extends AbstractClientFacingException
{
    public const CODE = 'UPSTREAM_UNAVAILABLE';
}
