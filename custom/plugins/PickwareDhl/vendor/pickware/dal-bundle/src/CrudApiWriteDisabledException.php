<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle;

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(Response::HTTP_FORBIDDEN)]
class CrudApiWriteDisabledException extends Exception implements JsonApiErrorSerializable
{
    private function __construct(private readonly JsonApiError $jsonApiError)
    {
        parent::__construct($jsonApiError->getDetail());
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }

    public static function entityWrite(string $entityName, DalApiEndpointMethod $method): self
    {
        return new self(new JsonApiError([
            'status' => Response::HTTP_FORBIDDEN,
            'title' => 'Forbidden',
            'detail' => sprintf(
                'Writing to entity "%s" (%s) via the CRUD API is not allowed.',
                $entityName,
                $method->value,
            ),
        ]));
    }
}
