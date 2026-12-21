<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ValidationBundle;

use Pickware\HttpUtils\JsonApi\JsonApiError;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;
use Throwable;

#[WithHttpStatus(statusCode: Response::HTTP_UNPROCESSABLE_ENTITY)]
class JsonRequestParameterException extends JsonValidatorException
{
    public static function create(string $message, ?Throwable $previous = null): self
    {
        return new self(
            new JsonApiError([
                'title' => 'Invalid request parameter',
                'detail' => $message,
            ]),
            $previous,
        );
    }
}
