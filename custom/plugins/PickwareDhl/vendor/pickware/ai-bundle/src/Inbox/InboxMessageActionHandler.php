<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox;

use JsonSerializable;
use Pickware\AiBundle\Agent\AgentException;
use Pickware\ValidationBundle\JsonSchema;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Carries out the answers to inbox message actions that name no target agent in the shop itself, while the operator
 * waits, instead of handing them to an agent.
 */
#[AutoconfigureTag]
interface InboxMessageActionHandler
{
    public function ownsAction(string $sendingAgentId, string $actionTechnicalName): bool;

    // Checked when the message is posted, so a malformed action is refused to its sender instead of to the operator.
    public function getPayloadJsonSchema(): JsonSchema;

    /**
     * Gives the answer and records it through {@see InboxMessageActionPerformer::giveAnswerElsewhere()}, so it takes
     * turns with every other answer to the message.
     *
     * @return JsonSerializable What the answer came to, for the operator who gave it
     *
     * @throws AgentException
     */
    public function performAction(string $actionId, Context $context): JsonSerializable;
}
