<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Recording;

use Pickware\AuditLogBundle\Attribution\AttributionResolver;
use Pickware\ShopwareExtensionsBundle\Context\ContextExtension;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// Wraps the controller, so writes it makes with a context of its own, such as createDefaultContext(), are recorded too.
class AuditLogApiRequestSubscriber implements EventSubscriberInterface
{
    /**
     * @param iterable<ApiRequestAuditPolicy> $policies
     */
    public function __construct(
        private readonly AttributionResolver $attributionResolver,
        private readonly AuditLogRecorder $auditLogRecorder,
        #[TaggedIterator(ApiRequestAuditPolicy::TAG_NAME)]
        private readonly iterable $policies,
    ) {}

    public static function getSubscribedEvents(): array
    {
        // Last, so every other listener still sees the original controller.
        return [
            KernelEvents::CONTROLLER_ARGUMENTS => [
                'onControllerArguments',
                -10000,
            ],
        ];
    }

    public function onControllerArguments(ControllerArgumentsEvent $event): void
    {
        // A sub request runs inside the scope its main request already opened.
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $context = ContextExtension::findFromRequest($request);
        if ($context === null) {
            return;
        }
        $attribution = $this->attributionResolver->findAttribution($context);
        if ($attribution === null) {
            return;
        }
        $scope = null;
        foreach ($this->policies as $policy) {
            $scope = $policy->getAuditLogScope($request, $attribution);
            if ($scope !== null) {
                break;
            }
        }
        if ($scope === null) {
            return;
        }

        $controller = $event->getController();
        $event->setController(
            fn(mixed ...$arguments): mixed => $this->auditLogRecorder->runInScope(
                $scope,
                $context,
                fn(): mixed => $controller(...$arguments),
            ),
            $event->getAttributes(),
        );
    }
}
