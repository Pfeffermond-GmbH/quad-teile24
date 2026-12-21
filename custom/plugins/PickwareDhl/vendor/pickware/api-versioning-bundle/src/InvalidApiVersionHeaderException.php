<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ApiVersioningBundle;

use InvalidArgumentException;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(statusCode: Response::HTTP_BAD_REQUEST)]
class InvalidApiVersionHeaderException extends InvalidArgumentException implements JsonApiErrorSerializable
{
    private function __construct(private readonly JsonApiError $jsonApiError)
    {
        parent::__construct($jsonApiError->getDetail() ?? 'Invalid API version header');
    }

    public static function missing(): self
    {
        return new self(new JsonApiError([
            'title' => 'Missing API version header',
            'detail' => sprintf('The request header \'%s\' is required.', ApiVersion::PICKWARE_API_VERSION_REQUEST_HEADER),
        ]));
    }

    public static function malformed(string $rawVersion): self
    {
        return new self(new JsonApiError([
            'title' => 'Invalid API version header',
            'detail' => sprintf(
                'The value \'%s\' of the request header \'%s\' is not a date in the format YYYY-MM-DD.',
                $rawVersion,
                ApiVersion::PICKWARE_API_VERSION_REQUEST_HEADER,
            ),
        ]));
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }
}
