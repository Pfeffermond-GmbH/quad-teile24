<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\DemodataGeneration\Command;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Sql\SqlUuid;
use Pickware\ShippingBundle\DemodataGeneration\DemodataAddresses;
use Shopware\Core\Checkout\Cart\Order\RecalculationService;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Shipping\ShippingMethodDefinition;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class PickwareShippingPatchShopwareDemodataCommand extends Command
{
    private const DOMESTIC_ORDER_REMAINDER = 1;
    private const INTERNATIONAL_ORDER_REMAINDER = 0;

    public function __construct(
        private readonly Connection $db,
        private readonly EntityManager $entityManager,
        private readonly RecalculationService $recalculationService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('pickware-shipping:demodata:patch-shopware-demodata');
        $this->addOption(
            'domestic-shipping-method',
            null,
            InputOption::VALUE_REQUIRED,
            'Name of a further shipping method that ships within Germany, which is created if it does not exist. Every fifth order is moved to it.',
        );
        $this->addOption(
            'international-shipping-method',
            null,
            InputOption::VALUE_REQUIRED,
            'Name of a shipping method that ships abroad, which is created if it does not exist. Every fifth order is moved to it and gets an address outside of Germany.',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Pickware Shipping demo data patcher');

        $io->warning('This command will overwrite existing data in your system. It should never be run in production.');
        do {
            $answer = mb_strtolower($io->ask('Do you want to continue? [y/n]', 'y'));
        } while ($answer !== 'y' && $answer !== 'n');
        if ($answer !== 'y') {
            return 0;
        }

        $io->text('✅ Adding a weight to all products.');
        $this->setProductWeight();
        $io->text('✅ Adding customs information to all products.');
        $this->addCustomsInformationToProducts();
        $io->text('✅ Replacing all order and customer addresses with deliverable German addresses.');
        $this->assignGermanAddresses('order_address');
        $this->assignGermanAddresses('customer_address');

        $domesticShippingMethodName = $input->getOption('domestic-shipping-method');
        if ($domesticShippingMethodName !== null) {
            $io->text(sprintf('✅ Moving every fifth order to shipping method \'%s\'.', $domesticShippingMethodName));
            $this->moveEveryFifthOrderToShippingMethod(
                $this->ensureShippingMethodExists($domesticShippingMethodName),
                self::DOMESTIC_ORDER_REMAINDER,
            );
        }

        $internationalShippingMethodName = $input->getOption('international-shipping-method');
        if ($internationalShippingMethodName !== null) {
            $internationalShippingMethodId = $this->ensureShippingMethodExists($internationalShippingMethodName);

            $io->text(sprintf(
                '✅ Moving every fifth order to shipping method \'%s\' and to a deliverable address abroad.',
                $internationalShippingMethodName,
            ));
            $this->moveEveryFifthOrderToShippingMethod($internationalShippingMethodId, self::INTERNATIONAL_ORDER_REMAINDER);
            $this->assignInternationalAddressesToOrdersOfShippingMethod($internationalShippingMethodId);
            $this->addShippingAddressesOfOrdersOfShippingMethodToTheirCustomers($internationalShippingMethodId);
        }

        $io->text('✅ Recalculating all orders, so that they are taxed for their new countries.');
        $this->recalculateOrders();

        $io->success('Done!');

        return 0;
    }

    private function setProductWeight(): void
    {
        $this->db->executeStatement(
            'UPDATE product SET weight = RAND();',
        );
    }

    private function addCustomsInformationToProducts(): void
    {
        $this->db->executeStatement(
            <<<'SQL'
                UPDATE `product_translation`
                SET `custom_fields` = '{
                    "pickware_shipping_customs_information_tariff_number": "10101010",
                    "pickware_shipping_customs_information_country_of_origin": "PL"
                }'
                SQL,
        );

        $uuid = SqlUuid::UUID_V4_GENERATION;
        $this->db->executeStatement(
            <<<SQL
                INSERT INTO `pickware_shipping_country_specific_tariff_number`
                    (`id`, `product_id`, `product_version_id`, `country_iso_code`, `tariff_number`, `created_at`)
                SELECT
                    {$uuid},
                    `product`.`id`,
                    `product`.`version_id`,
                    '',
                    '10101010',
                    UTC_TIMESTAMP(3)
                FROM `product`
                WHERE `product`.`version_id` = :liveVersionId
                    AND NOT EXISTS (
                        SELECT 1
                        FROM `pickware_shipping_country_specific_tariff_number` AS `tariff_number`
                        WHERE `tariff_number`.`product_id` = `product`.`id`
                            AND `tariff_number`.`product_version_id` = `product`.`version_id`
                            AND `tariff_number`.`country_iso_code` = ''
                    )
                SQL,
            ['liveVersionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION)],
        );
    }

    private function assignGermanAddresses(string $addressTable): void
    {
        $germanyId = $this->db->fetchOne('SELECT `id` FROM `country` WHERE `iso` = :iso', ['iso' => 'DE']);

        foreach (DemodataAddresses::GERMAN as $index => $address) {
            $this->db->executeStatement(
                <<<SQL
                    UPDATE `{$addressTable}`
                    SET
                        `street` = :street,
                        `zipcode` = :zipCode,
                        `city` = :city,
                        `country_id` = :countryId,
                        `country_state_id` = NULL
                    WHERE MOD(CRC32(`id`), :addressCount) = :index
                    SQL,
                [
                    'street' => $address['street'],
                    'zipCode' => $address['zipCode'],
                    'city' => $address['city'],
                    'countryId' => $germanyId,
                    'addressCount' => count(DemodataAddresses::GERMAN),
                    'index' => $index,
                ],
            );
        }
    }

    private function moveEveryFifthOrderToShippingMethod(string $shippingMethodId, int $remainder): void
    {
        $this->db->executeStatement(
            'UPDATE `order_delivery` SET `shipping_method_id` = :shippingMethodId WHERE MOD(CRC32(`order_id`), 5) = :remainder',
            [
                'shippingMethodId' => $shippingMethodId,
                'remainder' => $remainder,
            ],
        );
    }

    private function assignInternationalAddressesToOrdersOfShippingMethod(string $shippingMethodId): void
    {
        $countryIdsByIso = $this->db->fetchAllKeyValue(
            'SELECT `iso`, `id` FROM `country` WHERE `iso` IN (:isos)',
            ['isos' => array_column(DemodataAddresses::INTERNATIONAL, 'countryIso')],
            ['isos' => ArrayParameterType::STRING],
        );

        // All addresses of an order get the same address, so that it is taxed for the country it is shipped to.
        foreach (DemodataAddresses::INTERNATIONAL as $index => $address) {
            $this->db->executeStatement(
                <<<'SQL'
                    UPDATE `order_address`
                    INNER JOIN `order_delivery`
                        ON `order_delivery`.`order_id` = `order_address`.`order_id`
                        AND `order_delivery`.`order_version_id` = `order_address`.`order_version_id`
                    SET
                        `order_address`.`street` = :street,
                        `order_address`.`zipcode` = :zipCode,
                        `order_address`.`city` = :city,
                        `order_address`.`country_id` = :countryId,
                        `order_address`.`country_state_id` = NULL
                    WHERE `order_delivery`.`shipping_method_id` = :shippingMethodId
                        AND MOD(CRC32(`order_address`.`order_id`), :addressCount) = :index
                    SQL,
                [
                    'street' => $address['street'],
                    'zipCode' => $address['zipCode'],
                    'city' => $address['city'],
                    'countryId' => $countryIdsByIso[$address['countryIso']],
                    'shippingMethodId' => $shippingMethodId,
                    'addressCount' => count(DemodataAddresses::INTERNATIONAL),
                    'index' => $index,
                ],
            );
        }
    }

    /**
     * Shopware taxes a recalculated order for the customer address that equals its shipping address, if there is one.
     */
    private function addShippingAddressesOfOrdersOfShippingMethodToTheirCustomers(string $shippingMethodId): void
    {
        // The ID is derived from the address, so that running the command again restores the address it patched.
        $this->db->executeStatement(
            <<<'SQL'
                INSERT INTO `customer_address` (
                    `id`,
                    `customer_id`,
                    `country_id`,
                    `company`,
                    `department`,
                    `salutation_id`,
                    `title`,
                    `first_name`,
                    `last_name`,
                    `street`,
                    `zipcode`,
                    `city`,
                    `phone_number`,
                    `additional_address_line1`,
                    `additional_address_line2`,
                    `created_at`
                )
                SELECT
                    UNHEX(MD5(CONCAT(
                        HEX(`shipping_address`.`customer_id`),
                        HEX(`shipping_address`.`country_id`),
                        `shipping_address`.`zipcode`,
                        `shipping_address`.`street`
                    ))),
                    `shipping_address`.*,
                    UTC_TIMESTAMP(3)
                FROM (
                    SELECT DISTINCT
                        `order_customer`.`customer_id`,
                        `order_address`.`country_id`,
                        `order_address`.`company`,
                        `order_address`.`department`,
                        `order_address`.`salutation_id`,
                        `order_address`.`title`,
                        `order_address`.`first_name`,
                        `order_address`.`last_name`,
                        `order_address`.`street`,
                        `order_address`.`zipcode`,
                        `order_address`.`city`,
                        `order_address`.`phone_number`,
                        `order_address`.`additional_address_line1`,
                        `order_address`.`additional_address_line2`
                    FROM `order_delivery`
                    INNER JOIN `order_address`
                        ON `order_address`.`id` = `order_delivery`.`shipping_order_address_id`
                        AND `order_address`.`version_id` = `order_delivery`.`shipping_order_address_version_id`
                    INNER JOIN `order_customer`
                        ON `order_customer`.`order_id` = `order_delivery`.`order_id`
                        AND `order_customer`.`order_version_id` = `order_delivery`.`order_version_id`
                    WHERE `order_delivery`.`shipping_method_id` = :shippingMethodId
                        AND `order_customer`.`customer_id` IS NOT NULL
                ) AS `shipping_address`
                ON DUPLICATE KEY UPDATE
                    `country_id` = VALUES(`country_id`),
                    `country_state_id` = NULL,
                    `street` = VALUES(`street`),
                    `zipcode` = VALUES(`zipcode`),
                    `city` = VALUES(`city`)
                SQL,
            ['shippingMethodId' => $shippingMethodId],
        );
    }

    private function recalculateOrders(): void
    {
        $context = Context::createCLIContext();
        $orderIds = array_filter($this->entityManager->findAllIds(OrderDefinition::class, $context), is_string(...));
        foreach ($orderIds as $orderId) {
            $versionId = $this->entityManager->createVersion(OrderDefinition::class, $orderId, $context);
            $this->recalculationService->recalculate($orderId, $context->createWithVersionId($versionId));
            $this->entityManager->merge(OrderDefinition::class, $versionId, $context);
        }
    }

    /**
     * @return string the binary ID of the shipping method
     */
    private function ensureShippingMethodExists(string $name): string
    {
        $existingShippingMethodId = $this->db->fetchOne(
            'SELECT `shipping_method_id` FROM `shipping_method_translation` WHERE `name` = :name',
            ['name' => $name],
        );
        if (is_string($existingShippingMethodId)) {
            return $existingShippingMethodId;
        }

        $context = Context::createCLIContext();
        $defaultShippingMethodId = $this->db->fetchOne(
            'SELECT LOWER(HEX(`shipping_method_id`)) FROM `sales_channel` WHERE `type_id` = :apiTypeId ORDER BY `created_at`',
            ['apiTypeId' => Uuid::fromHexToBytes(Defaults::SALES_CHANNEL_TYPE_API)],
        );
        /** @var ShippingMethodEntity $defaultShippingMethod */
        $defaultShippingMethod = $this->entityManager->getByPrimaryKey(
            ShippingMethodDefinition::class,
            $defaultShippingMethodId,
            $context,
            ['salesChannels'],
        );

        $shippingMethodId = Uuid::randomHex();
        $this->entityManager->create(
            ShippingMethodDefinition::class,
            [
                [
                    'id' => $shippingMethodId,
                    'name' => $name,
                    'technicalName' => 'shipping_' . mb_strtolower((string) preg_replace('/\\W+/', '_', $name)),
                    'active' => true,
                    'availabilityRuleId' => $defaultShippingMethod->getAvailabilityRuleId(),
                    'deliveryTimeId' => $defaultShippingMethod->getDeliveryTimeId(),
                    'taxType' => $defaultShippingMethod->getTaxType(),
                    'prices' => [
                        [
                            'calculation' => 1,
                            'quantityStart' => 0,
                            'currencyPrice' => [
                                [
                                    'currencyId' => Defaults::CURRENCY,
                                    'net' => 0,
                                    'gross' => 0,
                                    'linked' => false,
                                ],
                            ],
                        ],
                    ],
                    'salesChannels' => array_map(
                        fn(string $salesChannelId) => ['id' => $salesChannelId],
                        array_values($defaultShippingMethod->getSalesChannels()?->getIds() ?? []),
                    ),
                ],
            ],
            $context,
        );

        return Uuid::fromHexToBytes($shippingMethodId);
    }
}
