<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

/**
 * DHL rejected the OAuth client credentials that we ship with the plugin, not the credentials of the shop operator.
 */
#[Exclude]
#[WithHttpStatus(Response::HTTP_INTERNAL_SERVER_ERROR)]
class DhlApiClientCredentialsException extends DhlApiClientException {}
