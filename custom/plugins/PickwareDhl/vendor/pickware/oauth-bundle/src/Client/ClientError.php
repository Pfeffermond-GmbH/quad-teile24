<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client;

use DomainException;
use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSource;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Throwable;

#[Exclude]
class ClientError extends Exception implements JsonApiErrorsSerializable
{
    public function __construct(
        private readonly JsonApiErrors $jsonApiErrors,
        ?Throwable $previous = null,
    ) {
        parent::__construct($jsonApiErrors->getThrowableMessage(), 0, $previous);
    }

    public static function clientNotFound(): self
    {
        return new self(new JsonApiErrors([
            new JsonApiError([
                'detail' => 'Client not found.',
            ]),
        ]));
    }

    public static function secretCannotBeRegenerated(DomainException $previous): self
    {
        return new self(new JsonApiErrors([
            new JsonApiError([
                'detail' => $previous->getMessage(),
            ]),
        ]), $previous);
    }

    public static function invalidClientMetadata(ClientMetadataValidationException $previous): self
    {
        return new self(new JsonApiErrors([
            new JsonApiError([
                'detail' => $previous->getMessage(),
            ]),
        ]), $previous);
    }

    /**
     * @param list<string> $propertyNames
     */
    public static function fieldsAreManagedByCimdDocument(array $propertyNames): self
    {
        return new self(new JsonApiErrors(array_map(
            fn(string $propertyName) => new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Field is managed by the CIMD document',
                    'de' => 'Feld wird vom CIMD-Dokument verwaltet',
                ],
                'detail' => [
                    'en' => sprintf(
                        'The %s field is managed by the CIMD document and cannot be changed directly.',
                        $propertyName,
                    ),
                    'de' => sprintf(
                        'Das Feld %s wird vom CIMD-Dokument verwaltet und kann nicht direkt geändert werden.',
                        $propertyName,
                    ),
                ],
                'source' => new JsonApiErrorSource(['pointer' => '/' . $propertyName]),
                'meta' => [
                    'propertyName' => $propertyName,
                ],
            ]),
            $propertyNames,
        )));
    }

    public function serializeToJsonApiErrors(): JsonApiErrors
    {
        return $this->jsonApiErrors;
    }
}
