<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Privacy;

use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigEntity;
use Pickware\ShippingBundle\Privacy\EmailTransferAgreement\EmailTransferAgreement;
use Pickware\ShippingBundle\Privacy\EmailTransferAgreement\EmailTransferAgreementCustomField;
use Pickware\ShippingBundle\Shipment\Address;
use Pickware\ShopwareExtensionsBundle\OrderDelivery\OrderDeliveryCollectionExtension;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;

class PrivacyService
{
    public const DATA_REMOVED_CODE__EMAIL_TRANSFER_DISABLED = 'EMAIL_TRANSFER_DISABLED';
    public const DATA_REMOVED_CODE__EMAIL_TRANSFER_NOT_ALLOWED = 'EMAIL_TRANSFER_NOT_ALLOWED';
    public const DATA_REMOVED_CODE__PHONE_TRANSFER_DISABLED = 'PHONE_TRANSFER_DISABLED';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    public function removePersonalDataFromOrderAddress(
        Address $address,
        string $orderId,
        Context $context,
    ): RemovedFieldTree {
        /** @var OrderEntity $order */
        $order = $this->entityManager->getOneBy(
            OrderDefinition::class,
            ['id' => $orderId],
            $context,
            ['deliveries.shippingMethod.pickwareShippingShippingMethodConfig'],
        );

        $orderDelivery = OrderDeliveryCollectionExtension::primaryOrderDelivery($order->getDeliveries());
        if ($orderDelivery === null || $orderDelivery->getShippingMethod() === null) {
            return new RemovedFieldTree();
        }

        /** @var ?ShippingMethodConfigEntity $shippingMethodConfig */
        $shippingMethodConfig = $orderDelivery->getShippingMethod()->getExtension('pickwareShippingShippingMethodConfig');
        if ($shippingMethodConfig === null) {
            return new RemovedFieldTree();
        }

        return $this->removePersonalDataFromOrderAddressUsingPrivacyConfiguration(
            $address,
            $order->getCustomFields(),
            $shippingMethodConfig->getPrivacyConfiguration(),
        );
    }

    /**
     * @param array<string, mixed>|null $orderCustomFields
     */
    public function removePersonalDataFromOrderAddressUsingPrivacyConfiguration(
        Address $address,
        ?array $orderCustomFields,
        PrivacyConfiguration $privacyConfiguration,
    ): RemovedFieldTree {
        $removedFields = new RemovedFieldTree();

        if (!$privacyConfiguration->isPhoneTransferAllowed()) {
            $address->setPhone('');
            $removedFields->addRemovedField(
                RemovedFieldNode::fromReason('phone', self::DATA_REMOVED_CODE__PHONE_TRANSFER_DISABLED),
            );
        }

        match ($privacyConfiguration->getEmailTransferPolicy()) {
            DataTransferPolicy::Always => null,
            DataTransferPolicy::Never => $this->removeEmailForSetting($address, $removedFields),
            DataTransferPolicy::AskCustomer => $this->removeEmailForOrder(
                $address,
                $orderCustomFields,
                $removedFields,
            ),
        };

        return $removedFields;
    }

    private function removeEmailForSetting(Address $address, RemovedFieldTree $removedFields): void
    {
        $address->setEmail('');
        $removedFields->addRemovedField(
            RemovedFieldNode::fromReason('email', self::DATA_REMOVED_CODE__EMAIL_TRANSFER_DISABLED),
        );
    }

    /**
     * @param array<string, mixed>|null $orderCustomFields
     */
    private function removeEmailForOrder(
        Address $address,
        ?array $orderCustomFields,
        RemovedFieldTree $removedFields,
    ): void {
        // If the feature flag was disabled but the transfer policy is set to ask_customer, we allow the transfer.
        if (!$this->featureFlagService->isActive('pickware-shipping-bundle.feature.data-transfer-ask-customer-policy')) {
            return;
        }

        if (
            $orderCustomFields === null
            || !array_key_exists(EmailTransferAgreementCustomField::TECHNICAL_NAME, $orderCustomFields)
        ) {
            $address->setEmail('');
            $removedFields->addRemovedField(
                RemovedFieldNode::fromReason('email', self::DATA_REMOVED_CODE__EMAIL_TRANSFER_NOT_ALLOWED),
            );

            return;
        }

        $dataTransferAgreement = EmailTransferAgreement::fromCustomFieldSet($orderCustomFields);
        if ($dataTransferAgreement->allowEmailTransfer) {
            return;
        }

        $address->setEmail('');
        $removedFields->addRemovedField(
            RemovedFieldNode::fromReason('email', self::DATA_REMOVED_CODE__EMAIL_TRANSFER_NOT_ALLOWED),
        );
    }
}
