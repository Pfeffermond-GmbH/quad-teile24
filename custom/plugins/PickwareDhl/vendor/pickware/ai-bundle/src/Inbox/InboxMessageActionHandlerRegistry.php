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

use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;

class InboxMessageActionHandlerRegistry
{
    /**
     * @param iterable<InboxMessageActionHandler> $actionHandlers
     */
    public function __construct(
        #[TaggedIterator(InboxMessageActionHandler::class)]
        private readonly iterable $actionHandlers,
    ) {}

    public function findOwningHandler(string $sendingAgentId, string $actionTechnicalName): ?InboxMessageActionHandler
    {
        foreach ($this->actionHandlers as $actionHandler) {
            if ($actionHandler->ownsAction($sendingAgentId, $actionTechnicalName)) {
                return $actionHandler;
            }
        }

        return null;
    }
}
