<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth;

use Pickware\DalBundle\EntityPostWriteValidationEvent;
use Pickware\DalBundle\EntityPreWriteValidationEvent;
use Pickware\DalBundle\EntityWriteValidationEventType;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\System\User\UserDefinition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class UserCredentialsChangedSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly OAuthGrantRevoker $grantRevoker) {}

    public static function getSubscribedEvents(): array
    {
        // Unlike user.written, this still runs inside the user update transaction. Both foreign keys cascade on deletion.
        return [
            EntityWriteValidationEventType::Pre->getEventName(UserDefinition::ENTITY_NAME) => 'requestChangeSet',
            EntityWriteValidationEventType::Post->getEventName(UserDefinition::ENTITY_NAME) => 'onUserUpdated',
        ];
    }

    public function requestChangeSet(EntityPreWriteValidationEvent $event): void
    {
        foreach ($event->getCommands() as $command) {
            if ($command instanceof UpdateCommand && $command->hasField('active')) {
                $command->requestChangeSet();
            }
        }
    }

    public function onUserUpdated(EntityPostWriteValidationEvent $event): void
    {
        $userIds = [];
        foreach ($event->getCommands() as $command) {
            if (!$command instanceof UpdateCommand) {
                continue;
            }

            $payload = $command->getPayload();
            $deactivated = isset($payload['active']) && !$payload['active'] && $command->getChangeSet()?->getBefore('active');
            if (isset($payload['password']) || $deactivated) {
                $userIds[] = $command->getPrimaryKey()['id'];
            }
        }

        $this->grantRevoker->revokeForUsers($userIds);
    }
}
