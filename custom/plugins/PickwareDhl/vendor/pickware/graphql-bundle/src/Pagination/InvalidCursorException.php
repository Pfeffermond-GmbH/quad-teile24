<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Pagination;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Raised when a {@see CursorCodec} cannot decode a cursor it received from
 * the client. Callers should translate this into a `GRAPHQL_VALIDATION` error
 * with the offending field path.
 */
#[Exclude]
final class InvalidCursorException extends RuntimeException {}
