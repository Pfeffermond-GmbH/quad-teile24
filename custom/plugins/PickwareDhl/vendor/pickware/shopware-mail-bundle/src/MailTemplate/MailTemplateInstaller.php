<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\MailTemplate;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\DalBundle\EntityManager;
use Pickware\InstallationLibrary\MailTemplate\MailTemplate as MailTemplateDto;
use Pickware\InstallationLibrary\MailTemplate\MailTemplateInstaller as LegacyMailTemplateInstaller;
use Pickware\InstallationLibrary\MailTemplate\MailTemplateTranslation as MailTemplateTranslationDto;
use Shopware\Core\Content\MailTemplate\Aggregate\MailTemplateTranslation\MailTemplateTranslationDefinition as ShopwareMailTemplateTranslationDefinition;
use Shopware\Core\Content\MailTemplate\MailTemplateDefinition as ShopwareMailTemplateDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * This installer is called during plugin install/update lifecycle. At this point not all services or entity definitions
 * of Pickware plugins are guaranteed to be loaded in the DI container. Therefore this installer must use plain SQL for
 * its own entity definitions (`pickware_shopware_mail_template_mail_template` and its translation aggregate). Shopware
 * core entity definitions are always available and can be used through the EntityManager.
 */
class MailTemplateInstaller
{
    private readonly LegacyMailTemplateInstaller $legacyInstaller;

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly Connection $connection,
    ) {
        $this->legacyInstaller = new LegacyMailTemplateInstaller($entityManager);
    }

    public function installMailTemplate(MailTemplateDto $mailTemplate, Context $context): void
    {
        $this->entityManager->runInTransactionWithRetry(function() use ($mailTemplate, $context): void {
            $previousBackup = $this->loadBackupByTechnicalName($mailTemplate->getTechnicalName());

            $this->legacyInstaller->installMailTemplate($mailTemplate, $context);

            $shopwareMailTemplateId = $this->resolveShopwareMailTemplateId($mailTemplate->getTechnicalName(), $context);
            if ($shopwareMailTemplateId === null) {
                return;
            }

            if ($previousBackup !== null) {
                $this->autoUpdateUserUnchangedTranslations(
                    $mailTemplate,
                    $previousBackup,
                    $shopwareMailTemplateId,
                    $context,
                );
            }

            $this->upsertBackup(
                $mailTemplate,
                $shopwareMailTemplateId,
                $previousBackup['id'] ?? null,
            );
        });
    }

    /**
     * @return array{id: string, translationsByLanguageId: array<string, array{content_html: ?string, content_plain: ?string}>}|null
     */
    private function loadBackupByTechnicalName(string $technicalName): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT LOWER(HEX(`id`)) AS id
                FROM `pickware_shopware_mail_template_mail_template`
                WHERE `technical_name` = :technicalName',
            ['technicalName' => $technicalName],
        );
        if ($row === false) {
            return null;
        }

        $translationRows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`language_id`)) AS language_id, `content_html`, `content_plain`
                FROM `pickware_shopware_mail_template_mail_template_translation`
                WHERE `pickware_shopware_mail_template_mail_template_id` = :backupId',
            ['backupId' => Uuid::fromHexToBytes($row['id'])],
        );

        $translationsByLanguageId = [];
        foreach ($translationRows as $translationRow) {
            $translationsByLanguageId[$translationRow['language_id']] = [
                'content_html' => $translationRow['content_html'],
                'content_plain' => $translationRow['content_plain'],
            ];
        }

        return [
            'id' => $row['id'],
            'translationsByLanguageId' => $translationsByLanguageId,
        ];
    }

    private function resolveShopwareMailTemplateId(string $technicalName, Context $context): ?string
    {
        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('mailTemplateType.technicalName', $technicalName))
            ->addSorting(new FieldSorting('createdAt', FieldSorting::ASCENDING))
            ->setLimit(1);

        $ids = $this->entityManager->findIdsBy(ShopwareMailTemplateDefinition::class, $criteria, $context);

        return $ids[0] ?? null;
    }

    /**
     * Update the user's mail template content (html and/or plain text) if and only if the current content is equal to
     * the default content. In other words: if the user did not change the template, we can update the template without
     * asking. If there are changes from the user, we do not overwrite them.
     *
     * @param array{id: string, translationsByLanguageId: array<string, array{content_html: ?string, content_plain: ?string}>} $previousBackup
     */
    private function autoUpdateUserUnchangedTranslations(
        MailTemplateDto $mailTemplate,
        array $previousBackup,
        string $shopwareMailTemplateId,
        Context $context,
    ): void {
        $localeCodes = array_map(
            static fn(MailTemplateTranslationDto $translation) => $translation->getLocaleCode(),
            $mailTemplate->getTranslations(),
        );
        $localeCodeToLanguageId = $this->loadLanguageIdsByLocaleCodes($localeCodes);
        $shopwareTranslationsByLanguageId = $this->loadShopwareTranslationsByLanguageId($shopwareMailTemplateId);

        $payloads = [];
        foreach ($mailTemplate->getTranslations() as $newTranslation) {
            $languageId = $localeCodeToLanguageId[$newTranslation->getLocaleCode()] ?? null;
            if ($languageId === null) {
                continue;
            }

            $previousTranslation = $previousBackup['translationsByLanguageId'][$languageId] ?? null;
            $shopwareTranslation = $shopwareTranslationsByLanguageId[$languageId] ?? null;
            if ($previousTranslation === null || $shopwareTranslation === null) {
                continue;
            }

            $payload = [
                'mailTemplateId' => $shopwareMailTemplateId,
                'languageId' => $languageId,
            ];
            $hasUpdate = false;
            if (
                $shopwareTranslation['content_html'] === $previousTranslation['content_html']
                && $shopwareTranslation['content_html'] !== $newTranslation->getContentHtml()
            ) {
                $payload['contentHtml'] = $newTranslation->getContentHtml();
                $hasUpdate = true;
            }
            if (
                $shopwareTranslation['content_plain'] === $previousTranslation['content_plain']
                && $shopwareTranslation['content_plain'] !== $newTranslation->getContentPlain()
            ) {
                $payload['contentPlain'] = $newTranslation->getContentPlain();
                $hasUpdate = true;
            }

            if ($hasUpdate) {
                $payloads[] = $payload;
            }
        }

        if ($payloads === []) {
            return;
        }

        $this->entityManager->upsert(
            ShopwareMailTemplateTranslationDefinition::class,
            $payloads,
            $context,
        );
    }

    /**
     * @param string[] $localeCodes
     *
     * @return array<string, string>
     */
    private function loadLanguageIdsByLocaleCodes(array $localeCodes): array
    {
        if ($localeCodes === []) {
            return [];
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT `locale`.`code` AS code, LOWER(HEX(`language`.`id`)) AS language_id
                FROM `locale`
                INNER JOIN `language` ON `language`.`locale_id` = `locale`.`id`
                WHERE `locale`.`code` IN (:localeCodes)',
            ['localeCodes' => array_values(array_unique($localeCodes))],
            ['localeCodes' => ArrayParameterType::STRING],
        );

        $localeCodeToLanguageId = [];
        foreach ($rows as $row) {
            $localeCodeToLanguageId[$row['code']] = $row['language_id'];
        }

        return $localeCodeToLanguageId;
    }

    /**
     * @return array<string, array{content_html: ?string, content_plain: ?string}>
     */
    private function loadShopwareTranslationsByLanguageId(string $shopwareMailTemplateId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`language_id`)) AS language_id, `content_html`, `content_plain`
                FROM `mail_template_translation`
                WHERE `mail_template_id` = :mailTemplateId',
            ['mailTemplateId' => Uuid::fromHexToBytes($shopwareMailTemplateId)],
        );

        $byLanguageId = [];
        foreach ($rows as $row) {
            $byLanguageId[$row['language_id']] = [
                'content_html' => $row['content_html'],
                'content_plain' => $row['content_plain'],
            ];
        }

        return $byLanguageId;
    }

    private function upsertBackup(
        MailTemplateDto $mailTemplate,
        string $shopwareMailTemplateId,
        ?string $existingBackupId,
    ): void {
        $backupId = $existingBackupId ?? Uuid::randomHex();
        $backupIdBytes = Uuid::fromHexToBytes($backupId);
        $shopwareMailTemplateIdBytes = Uuid::fromHexToBytes($shopwareMailTemplateId);

        $this->connection->executeStatement(
            'INSERT INTO `pickware_shopware_mail_template_mail_template` (
                `id`,
                `technical_name`,
                `mail_template_id`,
                `created_at`
            ) VALUES (
                :id,
                :technicalName,
                :mailTemplateId,
                UTC_TIMESTAMP(3)
            ) ON DUPLICATE KEY UPDATE
                `mail_template_id` = VALUES(`mail_template_id`),
                `updated_at` = UTC_TIMESTAMP(3)',
            [
                'id' => $backupIdBytes,
                'technicalName' => $mailTemplate->getTechnicalName(),
                'mailTemplateId' => $shopwareMailTemplateIdBytes,
            ],
        );

        $localeCodes = array_map(
            static fn(MailTemplateTranslationDto $translation) => $translation->getLocaleCode(),
            $mailTemplate->getTranslations(),
        );
        $localeCodeToLanguageId = $this->loadLanguageIdsByLocaleCodes($localeCodes);

        foreach ($mailTemplate->getTranslations() as $translation) {
            $languageId = $localeCodeToLanguageId[$translation->getLocaleCode()] ?? null;
            if ($languageId === null) {
                continue;
            }

            $this->connection->executeStatement(
                'INSERT INTO `pickware_shopware_mail_template_mail_template_translation` (
                    `pickware_shopware_mail_template_mail_template_id`,
                    `language_id`,
                    `content_html`,
                    `content_plain`,
                    `created_at`
                ) VALUES (
                    :backupId,
                    :languageId,
                    :contentHtml,
                    :contentPlain,
                    UTC_TIMESTAMP(3)
                ) ON DUPLICATE KEY UPDATE
                    `content_html` = VALUES(`content_html`),
                    `content_plain` = VALUES(`content_plain`),
                    `updated_at` = UTC_TIMESTAMP(3)',
                [
                    'backupId' => $backupIdBytes,
                    'languageId' => Uuid::fromHexToBytes($languageId),
                    'contentHtml' => $translation->getContentHtml(),
                    'contentPlain' => $translation->getContentPlain(),
                ],
            );
        }
    }
}
