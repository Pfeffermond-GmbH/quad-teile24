<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Flow;

use Closure;
use Pickware\ShopwareExtensionsBundle\Context\OriginalUserIdContextExtension;
use Shopware\Core\Content\Flow\Dispatching\Action\FlowAction;
use Shopware\Core\Content\Flow\Dispatching\Action\SetOrderStateAction;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

// Restores the original user context lost when FlowFactory replaces AdminApiSource with SystemSource, so state transitions are attributed to the correct user.
#[AsDecorator(SetOrderStateAction::class, priority: -10)]
class UserAwareSetOrderStateActionDecorator extends SetOrderStateAction
{
    public function __construct(
        #[AutowireDecorated]
        private readonly FlowAction $decorated,
    ) {}

    public static function getName(): string
    {
        return SetOrderStateAction::getName();
    }

    /**
     * @return array<int, string>
     */
    public function requirements(): array
    {
        return $this->decorated->requirements();
    }

    public function handleFlow(StorableFlow $flow): void
    {
        $originalContext = $flow->getContext();
        $extension = $originalContext->getExtension(OriginalUserIdContextExtension::EXTENSION_KEY);
        if ($extension instanceof OriginalUserIdContextExtension) {
            $this->bindContext($flow, $this->buildUserContext($originalContext, $extension->getUserId()));
            try {
                $this->decorated->handleFlow($flow);
            } finally {
                $this->bindContext($flow, $originalContext);
            }

            return;
        }

        $this->decorated->handleFlow($flow);
    }

    private function buildUserContext(Context $originalContext, string $userId): Context
    {
        $adminSource = new AdminApiSource($userId);
        $adminSource->setIsAdmin(true);

        $userContext = new Context(
            $adminSource,
            $originalContext->getRuleIds(),
            $originalContext->getCurrencyId(),
            $originalContext->getLanguageIdChain(),
            $originalContext->getVersionId(),
            $originalContext->getCurrencyFactor(),
            $originalContext->considerInheritance(),
            $originalContext->getTaxState(),
            $originalContext->getRounding(),
        );
        $userContext->setExtensions($originalContext->getExtensions());
        if ($originalContext->getStates() !== []) {
            $userContext->addState(...$originalContext->getStates());
        }

        return $userContext;
    }

    private function bindContext(StorableFlow $flow, Context $context): void
    {
        Closure::bind(function(Context $context): void {
            $this->context = $context;
        }, $flow, StorableFlow::class)($context);
    }
}
