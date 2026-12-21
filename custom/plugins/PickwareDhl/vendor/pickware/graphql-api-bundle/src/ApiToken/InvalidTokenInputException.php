<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiToken;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Validation failure raised by {@see TokenManagementService} when token
 * input is invalid (empty name, name longer than 255, no assignments,
 * deprecated scope on a fresh assignment, unknown scope id).
 *
 * Plain {@see RuntimeException} so the admin controller can translate
 * it into an HTTP 400 without coupling to the framework's error stack.
 */
#[Exclude]
final class InvalidTokenInputException extends RuntimeException {}
