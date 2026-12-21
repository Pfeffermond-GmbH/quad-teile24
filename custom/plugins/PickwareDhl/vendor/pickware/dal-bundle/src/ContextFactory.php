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

use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\Language\LanguageDefinition;
use Shopware\Core\System\Language\LanguageEntity;

class ContextFactory
{
    private EntityManager $entityManager;

    public function __construct(EntityManager $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function deriveOrderContext(string $orderId, Context $context): Context
    {
        /** @var OrderEntity $order */
        $order = $this->entityManager->getByPrimaryKey(OrderDefinition::class, $orderId, $context, [
            'currency',
            'language',
        ]);

        // See Shopware's code:
        // https://github.com/shopware/shopware/blob/d36be415b939a03d5db294e294fc8004ee840889/src/Core/Checkout/Order/SalesChannel/OrderService.php#L500-L518
        // Unlike Shopware, the extensions are kept: flows on Shopware 6.6 read the acting user from one.
        $orderContext = Context::createFrom($context);
        $orderContext->assign([
            'currencyId' => $order->getCurrencyId(),
            'languageIdChain' => self::makeLanguageIdChain($order->getLanguage()),
            'currencyFactor' => $order->getCurrencyFactor(),
            'taxState' => $order->getTaxStatus(),
        ]);

        return $orderContext;
    }

    public function createLocalizedContext(string $languageId, Context $context): Context
    {
        /** @var LanguageEntity $language */
        $language = $this->entityManager->getByPrimaryKey(
            LanguageDefinition::class,
            $languageId,
            $context,
        );

        $localizedContext = Context::createFrom($context);
        $localizedContext->assign([
            'languageIdChain' => self::makeLanguageIdChain($language),
        ]);

        return $localizedContext;
    }

    /**
     * @return string[]
     */
    private static function makeLanguageIdChain(LanguageEntity $language): array
    {
        if ($language->getId() === Defaults::LANGUAGE_SYSTEM) {
            return [Defaults::LANGUAGE_SYSTEM];
        }

        return array_values(array_unique(array_filter([
            $language->getId(),
            $language->getParentId(),
            Defaults::LANGUAGE_SYSTEM,
        ])));
    }
}
