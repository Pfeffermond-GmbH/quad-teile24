<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Context;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;

// Async path: Context::$extensions are excluded from serialization (#[Ignore]), so AdminApiSource is read from the
// deserialized context to re-add OriginalUserIdContextExtension before the message is handled.
//
// We use WorkerMessageReceivedEvent instead of a #[AsDecorator('messenger.bus.default.middleware.handle_message')]
// middleware because old erp-bundle versions (before commit 781b3795a0e5158e550ef0cd3166aa61852db7ee) have
// DeadlockRetryMiddleware with a HandleMessageMiddleware concrete-class constructor argument. Adding another
// decorator to the same service causes Symfony to rearrange its service aliases, making HandleMessageMiddleware no
// longer resolvable by class name for autowiring, which breaks container compilation at startup.
//
// Future work: Once erp-bundle commit 781b3795a0e5158e550ef0cd3166aa61852db7ee is expected to be present on all customer
// systems, replace this subscriber with a middleware decorator on
// 'messenger.bus.default.middleware.handle_message' with priority 10. This can be done after "enough time" has passed.
class AdminApiContextExtensionWorkerSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [WorkerMessageReceivedEvent::class => 'onWorkerMessageReceived'];
    }

    public function onWorkerMessageReceived(WorkerMessageReceivedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();
        if (!$message instanceof ContextAwareInterface) {
            return;
        }
        $context = $message->getContext();
        $userId = ContextExtension::findUserId($context);
        if ($userId === null) {
            return;
        }
        $context->addExtension(
            OriginalUserIdContextExtension::EXTENSION_KEY,
            new OriginalUserIdContextExtension($userId),
        );
    }
}
