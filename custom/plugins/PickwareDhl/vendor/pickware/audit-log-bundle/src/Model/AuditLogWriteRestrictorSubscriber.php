<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Model;

use Pickware\DalBundle\EntityPreWriteValidationEvent;
use Pickware\DalBundle\EntityWriteValidationEventType;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Only `AuditLogWriter` and the retention task write the audit log, both through DBAL, so any DAL write is a
 * client trying to forge or erase what an AI did. `DisableDalApiEndpoints` leaves the sync API and nested writes
 * open, so the rejection lives here.
 */
class AuditLogWriteRestrictorSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            EntityWriteValidationEventType::Pre->getEventName(AuditLogEntryDefinition::ENTITY_NAME) => 'rejectWrite',
            EntityWriteValidationEventType::Pre->getEventName(AuditLogEntityChangeDefinition::ENTITY_NAME) => 'rejectWrite',
        ];
    }

    public function rejectWrite(EntityPreWriteValidationEvent $event): void
    {
        if (count($event->getCommands()) === 0) {
            return;
        }

        throw new AuditLogWriteValidationException(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'The audit log is read-only',
                    'de' => 'Das Audit-Log kann nicht geändert werden',
                ],
                'detail' => [
                    'en' => 'Entries of the audit log cannot be created, changed or deleted.',
                    'de' => 'Einträge im Audit-Log können nicht erstellt, geändert oder gelöscht werden.',
                ],
            ]),
        ]));
    }
}
