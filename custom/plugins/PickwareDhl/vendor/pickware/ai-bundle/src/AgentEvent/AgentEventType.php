<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\AgentEvent;

// The events an agent is run on that no webhook topic reports; every other event type is a topic name of the shop's webhook topic catalog.
enum AgentEventType: string
{
    // Deliberately not subscribable: the merchant's flow names the one agent it starts, like starting it by hand.
    case FlowBuilderAgentTriggered = 'flow_builder.agent_triggered';

    // Deliberately not subscribable: an inbox action is addressed to one agent, so it is delivered without a subscription.
    case InboxActionChosen = 'inbox.action_chosen';
}
