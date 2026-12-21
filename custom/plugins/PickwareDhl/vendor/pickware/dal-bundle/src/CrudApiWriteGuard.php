<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWriteEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StorageAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\UpdatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\UpdatedByField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\VersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\CascadeDeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\InsertCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\SetNullOnDeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\WriteCommand;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shopware 6.7.9.1 runs only the client's own entity and sync writes in the CRUD API scope: https://github.com/shopware/shopware/blob/v6.7.9.1/src/Core/Framework/Api/Controller/ApiController.php#L806
 */
class CrudApiWriteGuard implements EventSubscriberInterface
{
    /**
     * @param array<string, list<string>> $disabledMethodsPerEntity
     */
    public function __construct(
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
        private readonly array $disabledMethodsPerEntity = [],
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [EntityWriteEvent::class => 'rejectDisabledEntityWrites'];
    }

    public function rejectDisabledEntityWrites(EntityWriteEvent $event): void
    {
        if ($event->getContext()->getScope() !== Context::CRUD_API_SCOPE) {
            return;
        }

        foreach ($event->getCommands() as $command) {
            $entityName = $command->getEntityName();
            $disabledMethods = $this->disabledMethodsPerEntity[$entityName] ?? [];
            if ($disabledMethods === []) {
                continue;
            }

            $method = $this->getWrittenMethod($command);
            if ($method !== null && in_array($method->value, $disabledMethods, true)) {
                throw CrudApiWriteDisabledException::entityWrite($entityName, $method);
            }
        }
    }

    private function getWrittenMethod(WriteCommand $command): ?DalApiEndpointMethod
    {
        // Both only carry out what deleting the referenced entity implies, like the database constraints would.
        if ($command instanceof CascadeDeleteCommand || $command instanceof SetNullOnDeleteCommand) {
            return null;
        }

        return match (true) {
            $command instanceof InsertCommand => DalApiEndpointMethod::Create,
            $command instanceof DeleteCommand => DalApiEndpointMethod::Delete,
            $command instanceof UpdateCommand && $this->changesClientData($command) => DalApiEndpointMethod::Update,
            default => null,
        };
    }

    /**
     * A write into a to-many association of the entity (e.g. its tags) updates it only with the fields the DAL fills in.
     */
    private function changesClientData(UpdateCommand $command): bool
    {
        $automaticStorageNames = [];
        foreach ($this->definitionInstanceRegistry->getByEntityName($command->getEntityName())->getFields() as $field) {
            $isAutomatic = $field instanceof UpdatedAtField
                || $field instanceof UpdatedByField
                || $field instanceof VersionField
                || $field instanceof ReferenceVersionField;
            if ($isAutomatic && $field instanceof StorageAware) {
                $automaticStorageNames[] = $field->getStorageName();
            }
        }

        return array_diff(array_keys($command->getPayload()), $automaticStorageNames) !== [];
    }
}
