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
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;

// Kept apart from AgentException, which carries the status it is answered with: only the boundary that received the agent id knows whether its caller chose it.
class PickwareAgentReservedException extends Exception implements JsonApiErrorsSerializable
{
    public function __construct(private readonly JsonApiErrors $jsonApiErrors)
    {
        parent::__construct($jsonApiErrors->getThrowableMessage());
    }

    public function serializeToJsonApiErrors(): JsonApiErrors
    {
        return $this->jsonApiErrors;
    }

    public static function pickwareAgentIsReserved(string $agentId): self
    {
        return new self(
            new JsonApiErrors([
                new LocalizableJsonApiError([
                    'title' => [
                        'en' => 'Pickware agent is reserved',
                        'de' => 'Pickware-Agent ist reserviert',
                    ],
                    'detail' => [
                        'en' => 'The Pickware agent is run by Pickware itself, so it cannot be changed, deleted, switched on or off, or started in this shop.',
                        'de' => 'Der Pickware-Agent wird von Pickware selbst betrieben und kann deshalb in diesem Shop weder geändert noch gelöscht noch ein- oder ausgeschaltet noch gestartet werden.',
                    ],
                    'meta' => ['agentId' => $agentId],
                ]),
            ]),
        );
    }
}
