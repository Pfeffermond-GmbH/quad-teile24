<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle\IdResolver;

use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use RuntimeException;

class StateMachineStateNotFoundException extends RuntimeException implements JsonApiErrorSerializable
{
    private const ERROR_CODE = 'PICKWARE_DAL_BUNDLE__ID_RESOLVER__STATE_MACHINE_STATE_NOT_FOUND';

    public function __construct(private readonly JsonApiError $jsonApiError)
    {
        parent::__construct($jsonApiError->getDetail());
    }

    public static function create(string $stateMachineTechnicalName, string $stateTechnicalName): self
    {
        return new self(new JsonApiError([
            'code' => self::ERROR_CODE,
            'title' => 'State machine state not found',
            'detail' => sprintf(
                'No state machine state found for technical name \'%s\' in state machine \'%s\'.',
                $stateTechnicalName,
                $stateMachineTechnicalName,
            ),
            'meta' => [
                'stateMachineTechnicalName' => $stateMachineTechnicalName,
                'stateTechnicalName' => $stateTechnicalName,
            ],
        ]));
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }
}
