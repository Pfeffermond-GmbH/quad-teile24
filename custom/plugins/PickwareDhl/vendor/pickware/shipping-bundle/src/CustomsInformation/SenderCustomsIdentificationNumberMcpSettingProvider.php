<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation;

use Mcp\Exception\ToolCallException;
use Pickware\AiBundle\Mcp\Setting\McpSetting;
use Pickware\AiBundle\Mcp\Setting\McpSettingArea;
use Pickware\AiBundle\Mcp\Setting\McpSettingProvider;
use Pickware\AiBundle\Mcp\Setting\McpSettingScope;
use Pickware\AiBundle\Mcp\Setting\McpSettingType;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Translation;
use Pickware\ShippingBundle\CustomsInformation\Model\CustomsIdentificationNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\CustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\CustomsIdentificationNumberEntity;
use Pickware\ShippingBundle\CustomsInformation\Model\SenderCustomsIdentificationNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\SenderCustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\Shipment\CustomsIdentificationNumberType;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * The customs identification numbers of the sender, like the card on the common shipping settings page. A sales
 * channel with numbers of its own replaces the numbers for all sales channels completely.
 */
class SenderCustomsIdentificationNumberMcpSettingProvider implements McpSettingProvider
{
    public const KEY = 'PickwareShippingBundle.common.senderCustomsIdentificationNumbers';

    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function getSettings(): array
    {
        $shipping = new McpSettingArea(new Translation(german: 'Versand', english: 'Shipping'));

        return [
            new McpSetting(
                key: self::KEY,
                area: new McpSettingArea(new Translation(german: 'Zollinformationen für Exportdokumente', english: 'Customs information for export documents'), parent: $shipping),
                label: new Translation(german: 'Zollnummern des Absenders', english: 'Customs identification numbers of the sender'),
                description: sprintf(
                    'The EORI, VAT and other customs numbers of the sender that shipping labels and export documents carry. A list of `{"type": string, "issuerCountryIsoCode": string, "number": string}`, where `type` is one of %s and `issuerCountryIsoCode` is the two-letter ISO code of the issuing country. Pass the whole list; to add or remove one number, read the list first and change it. A sales channel with numbers of its own does not use the numbers for all sales channels at all; a sales channel without them reads as `null` and uses the numbers for all sales channels, so start from those to add a number for it. `null` for a sales channel removes its own numbers.',
                    implode(', ', array_map(fn(CustomsIdentificationNumberType $type) => sprintf('`%s`', $type->value), CustomsIdentificationNumberType::cases())),
                ),
                type: McpSettingType::Json,
                scope: McpSettingScope::SalesChannel,
                nullable: true,
            ),
        ];
    }

    public function getValue(McpSetting $setting, ?string $scopeId, Context $context): mixed
    {
        $numbers = array_map(
            fn(CustomsIdentificationNumberEntity $number) => $number->toCustomsIdentificationNumber()->jsonSerialize(),
            array_values($this->getLinks($scopeId, $context)->map(fn($link) => $link->getCustomsIdentificationNumber())),
        );
        if ($numbers !== []) {
            return $numbers;
        }

        return $scopeId === null ? [] : null;
    }

    public function setValue(McpSetting $setting, mixed $value, ?string $scopeId, Context $context): void
    {
        $numbers = array_map(fn(mixed $number) => self::normalizeNumber($setting, $number), $value === null ? [] : (array_is_list($value) ? $value : [null]));
        // Keyed by the values as strings, because comparing them loosely equates numbers such as `0012` and `12`
        $numbers = array_values(array_combine(array_map(fn(array $number) => implode("\0", $number), $numbers), $numbers));

        $this->entityManager->runInTransactionWithRetry(function() use ($numbers, $scopeId, $context): void {
            $links = $this->getLinks($scopeId, $context);
            if ($links->count() > 0) {
                $this->entityManager->delete(SenderCustomsIdentificationNumberDefinition::class, array_values($links->getIds()), $context);
            }
            if ($numbers === []) {
                return;
            }

            /** @var CustomsIdentificationNumberCollection $existingNumbers */
            $existingNumbers = $this->entityManager->findBy(
                CustomsIdentificationNumberDefinition::class,
                ['number' => array_column($numbers, 'number')],
                $context,
            );
            $this->entityManager->create(
                SenderCustomsIdentificationNumberDefinition::class,
                array_map(
                    function(array $number) use ($existingNumbers, $scopeId): array {
                        $existingNumber = $existingNumbers->firstWhere(
                            fn(CustomsIdentificationNumberEntity $entity) => $entity->getType()->value === $number['type']
                                && $entity->getIssuerCountryIsoCode() === $number['issuerCountryIsoCode']
                                && $entity->getNumber() === $number['number'],
                        );

                        return [
                            'id' => Uuid::randomHex(),
                            'salesChannelId' => $scopeId,
                            'customsIdentificationNumber' => $existingNumber !== null ? ['id' => $existingNumber->getId()] : [
                                'id' => Uuid::randomHex(),
                                ...$number,
                            ],
                        ];
                    },
                    $numbers,
                ),
                $context,
            );
        });
    }

    public function getReadAclPrivileges(): array
    {
        return [
            SenderCustomsIdentificationNumberDefinition::ENTITY_NAME . ':read',
            CustomsIdentificationNumberDefinition::ENTITY_NAME . ':read',
        ];
    }

    public function getWriteAclPrivileges(): array
    {
        return [
            SenderCustomsIdentificationNumberDefinition::ENTITY_NAME . ':read',
            SenderCustomsIdentificationNumberDefinition::ENTITY_NAME . ':create',
            SenderCustomsIdentificationNumberDefinition::ENTITY_NAME . ':delete',
            CustomsIdentificationNumberDefinition::ENTITY_NAME . ':read',
            CustomsIdentificationNumberDefinition::ENTITY_NAME . ':create',
        ];
    }

    private function getLinks(?string $salesChannelId, Context $context): SenderCustomsIdentificationNumberCollection
    {
        /** @var SenderCustomsIdentificationNumberCollection $links */
        $links = $this->entityManager->findBy(
            SenderCustomsIdentificationNumberDefinition::class,
            ['salesChannelId' => $salesChannelId],
            $context,
            ['customsIdentificationNumber'],
        );

        return $links;
    }

    /**
     * @return array{type: string, issuerCountryIsoCode: string, number: string}
     */
    private static function normalizeNumber(McpSetting $setting, mixed $number): array
    {
        $type = is_array($number) && is_string($number['type'] ?? null) ? CustomsIdentificationNumberType::tryFrom($number['type']) : null;
        $issuerCountryIsoCode = is_array($number) && is_string($number['issuerCountryIsoCode'] ?? null) ? mb_strtoupper($number['issuerCountryIsoCode']) : '';
        $value = is_array($number) && is_string($number['number'] ?? null) ? trim($number['number']) : '';
        if ($type === null || preg_match('/^[A-Z]{2}$/', $issuerCountryIsoCode) !== 1 || $value === '') {
            throw new ToolCallException(sprintf(
                'The value for the setting \'%s\' is invalid: every entry must be an object with a known `type`, a two-letter `issuerCountryIsoCode` and a non-empty `number`.',
                $setting->key,
            ));
        }

        return [
            'type' => $type->value,
            'issuerCountryIsoCode' => $issuerCountryIsoCode,
            'number' => $value,
        ];
    }
}
