<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle\EntityDeletionProtection;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\Validation\WriteConstraintViolationException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A DeletionProtector that also gets the other entities of the same write operation. Implement this instead of
 * DeletionProtector when the protection depends on entities that may be deleted alongside the protected one.
 */
#[AutoconfigureTag('pickware-dal-bundle.entity_deletion_protection')]
interface BatchAwareDeletionProtector
{
    public function getEntityDefinitionEntityName(): string;

    public function isDeletionProtected(DeleteCommand $command, DeletionBatch $deletionBatch, Context $context): bool;

    public function getException(DeleteCommand $command, Context $context): WriteConstraintViolationException;
}
