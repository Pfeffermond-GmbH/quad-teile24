<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Exception;
use Pickware\DalBundle\WriteValidationError;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;

class PickwareAgentValidationException extends Exception implements JsonApiErrorsSerializable, WriteValidationError
{
    public function __construct(private readonly JsonApiErrors $jsonApiErrors)
    {
        parent::__construct($jsonApiErrors->getThrowableMessage());
    }

    public function serializeToJsonApiErrors(): JsonApiErrors
    {
        return $this->jsonApiErrors;
    }

    public static function pickwareAgentIsProtected(): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Pickware agent is protected',
                    'de' => 'Pickware-Agent ist geschützt',
                ],
                'detail' => [
                    'en' => 'The Pickware agent is run by Pickware itself, so it must not be changed or deleted.',
                    'de' => 'Der Pickware-Agent wird von Pickware selbst betrieben und darf deshalb weder geändert noch gelöscht werden.',
                ],
            ]),
        ]));
    }
}
