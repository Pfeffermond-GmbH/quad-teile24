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

use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\DalBundle\EntityPreWriteValidationEvent;
use Pickware\DalBundle\EntityWriteValidationEventType;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * The sync API and nested writes pass the closed generic endpoints, and a changed or deleted Pickware agent record would lose the answers to its messages for good.
 */
class PickwareAgentWriteRestrictorSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            EntityWriteValidationEventType::Pre->getEventName(AgentDefinition::ENTITY_NAME) => 'restrictWrite',
        ];
    }

    public function restrictWrite(EntityPreWriteValidationEvent $event): void
    {
        foreach ($event->getCommands() as $command) {
            if (
                ($command instanceof UpdateCommand || $command instanceof DeleteCommand)
                && $command->getPrimaryKey()['id'] === AgentDefinition::PICKWARE_AGENT_ID_BIN
            ) {
                throw PickwareAgentValidationException::pickwareAgentIsProtected();
            }
        }
    }
}
