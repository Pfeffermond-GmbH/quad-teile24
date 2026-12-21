<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api\Requests;

use DateTimeImmutable;
use GuzzleHttp\Psr7\Request;

class GetManifestRequest extends Request
{
    public function __construct(DateTimeImmutable $date, string $billingNumber)
    {
        parent::__construct(
            'GET',
            sprintf('manifests?%s', http_build_query([
                'date' => $date->format('Y-m-d'),
                'billingNumber' => $billingNumber,
            ])),
        );
    }
}
