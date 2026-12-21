<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\EmailDraft;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Mcp\Document\DocumentContentsException;
use Pickware\AiBundle\Mcp\Document\DocumentContentsLoader;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Shopware\Core\Content\Mail\Service\AbstractMailService;
use Shopware\Core\Content\Mail\Service\MailService;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Api\ApiException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Sends an e-mail the chat drafted, as the user edited it. An e-mail to a customer is sent only as a sales channel the
 * customer belongs to.
 *
 * @phpstan-import-type FileAttachment from EmailDraft
 */
class EmailDraftService
{
    // Wire contract with the chat worker (pickware/pickware-ai), which drafts no e-mail beyond these limits, and with
    // `email-draft.js`, which keeps the user from editing a draft beyond them.
    public const MAX_RECIPIENT_COUNT = 20;
    public const MAX_ATTACHMENTS_SIZE_IN_BYTES = 20 * 1024 * 1024;

    // The text is passed to Shopware's mail renderer as data, never as the template, so that whatever the user wrote
    // is sent as written and never evaluated as Twig.
    private const TEMPLATE_DATA_KEY = 'pickwareAiEmailDraft';

    public function __construct(
        private readonly DocumentContentsLoader $documentContentsLoader,
        #[Autowire(service: MailService::class)]
        private readonly AbstractMailService $mailService,
        private readonly Connection $connection,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    /**
     * @throws EmailDraftException
     */
    public function sendEmailDraft(EmailDraft $emailDraft, Context $context): void
    {
        if ($this->featureFlagService->isActive(DisableFreeformMailContentOpsFeatureFlag::NAME)) {
            throw EmailDraftException::sendingDisabled();
        }
        if ($emailDraft->getRecipientCount() > self::MAX_RECIPIENT_COUNT) {
            throw EmailDraftException::tooManyRecipients($emailDraft->getRecipientCount(), self::MAX_RECIPIENT_COUNT);
        }

        $this->assertCustomersAreAddressedInTheirSalesChannel($emailDraft);

        $binAttachments = [
            ...$this->loadDocumentAttachments($emailDraft, $context),
            ...$this->decodeFileAttachments($emailDraft),
        ];
        $attachmentsSizeInBytes = array_sum(array_map(
            fn(array $binAttachment): int => mb_strlen($binAttachment['content'], '8bit'),
            $binAttachments,
        ));
        if ($attachmentsSizeInBytes > self::MAX_ATTACHMENTS_SIZE_IN_BYTES) {
            throw EmailDraftException::attachmentsTooLarge($attachmentsSizeInBytes, self::MAX_ATTACHMENTS_SIZE_IN_BYTES);
        }

        // Shopware 6.6 reads both keys unconditionally, so they are passed even when null, which later
        // versions' `MailData` type does not admit. The sales channel decides the sender address; without one,
        // the shop's own is used.
        /** @var array<string, mixed> $mailData */
        $mailData = [
            'salesChannelId' => $emailDraft->getSalesChannelId(),
            'senderName' => null,
            'recipients' => $this->createAddressList($emailDraft->getTo()),
            ...($emailDraft->getCc() === [] ? [] : ['recipientsCc' => $this->createAddressList($emailDraft->getCc())]),
            ...($emailDraft->getBcc() === [] ? [] : ['recipientsBcc' => $this->createAddressList($emailDraft->getBcc())]),
            'subject' => sprintf('{{ %s.subject }}', self::TEMPLATE_DATA_KEY),
            'contentPlain' => sprintf('{{ %s.body }}', self::TEMPLATE_DATA_KEY),
            'contentHtml' => sprintf('{{ %s.body|nl2br }}', self::TEMPLATE_DATA_KEY),
            'binAttachments' => $binAttachments,
        ];
        $mail = $this->mailService->send(
            $mailData,
            $context,
            [
                self::TEMPLATE_DATA_KEY => [
                    'subject' => $emailDraft->getSubject(),
                    'body' => $emailDraft->getBody(),
                ],
            ],
        );
        if ($mail === null) {
            throw EmailDraftException::notSent();
        }
    }

    /**
     * A customer belongs to the sales channel they registered in and to every sales channel they ordered in.
     *
     * @throws EmailDraftException
     */
    private function assertCustomersAreAddressedInTheirSalesChannel(EmailDraft $emailDraft): void
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT `customer`.`email`, LOWER(HEX(`customer`.`sales_channel_id`)) AS `salesChannelId`
                FROM `customer`
                WHERE `customer`.`email` IN (:emailAddresses)
                UNION
                SELECT `customer`.`email`, LOWER(HEX(`order`.`sales_channel_id`)) AS `salesChannelId`
                FROM `customer`
                INNER JOIN `order_customer` ON `order_customer`.`customer_id` = `customer`.`id`
                INNER JOIN `order`
                    ON `order`.`id` = `order_customer`.`order_id`
                    AND `order`.`version_id` = `order_customer`.`order_version_id`
                WHERE `customer`.`email` IN (:emailAddresses)
                    AND `order`.`version_id` = :liveVersionId
                SQL,
            [
                'emailAddresses' => $emailDraft->getRecipients(),
                'liveVersionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION),
            ],
            ['emailAddresses' => ArrayParameterType::STRING],
        );
        $salesChannelIdsByEmailAddress = [];
        foreach ($rows as $row) {
            $salesChannelIdsByEmailAddress[mb_strtolower($row['email'])][] = $row['salesChannelId'];
        }

        foreach ($emailDraft->getRecipients() as $emailAddress) {
            $customerSalesChannelIds = $salesChannelIdsByEmailAddress[mb_strtolower($emailAddress)] ?? [];
            if ($customerSalesChannelIds === []) {
                continue;
            }
            if ($emailDraft->getSalesChannelId() === null) {
                throw EmailDraftException::customerAddressedWithoutSalesChannel($emailAddress);
            }
            if (!in_array($emailDraft->getSalesChannelId(), $customerSalesChannelIds, true)) {
                throw EmailDraftException::customerAddressedInAnotherSalesChannel($emailAddress, $emailDraft->getSalesChannelId());
            }
        }
    }

    /**
     * @return list<array{content: string, fileName: string, mimeType: string}>
     * @throws EmailDraftException
     */
    private function loadDocumentAttachments(EmailDraft $emailDraft, Context $context): array
    {
        if ($emailDraft->getDocumentAttachments() === []) {
            return [];
        }
        $missingPrivileges = array_values(array_filter(
            $this->documentContentsLoader->getRequiredAclPrivileges(),
            fn(string $privilege): bool => !$context->isAllowed($privilege),
        ));
        if ($missingPrivileges !== []) {
            throw ApiException::missingPrivileges($missingPrivileges);
        }

        $binAttachments = [];
        foreach ($emailDraft->getDocumentAttachments() as $documentAttachment) {
            try {
                $documentContents = $this->documentContentsLoader->loadDocumentContents(
                    $documentAttachment['documentType'],
                    $documentAttachment['documentId'],
                    $context,
                );
            } catch (DocumentContentsException $e) {
                throw EmailDraftException::documentAttachmentNotLoadable($documentAttachment['documentId'], $e);
            }
            $binAttachments[] = [
                'content' => $documentContents->getContents(),
                'fileName' => $documentContents->getFileName() ?? $documentAttachment['documentId'],
                'mimeType' => $documentContents->getMimeType(),
            ];
        }

        return $binAttachments;
    }

    /**
     * @return list<array{content: string, fileName: string, mimeType: string}>
     * @throws EmailDraftException
     */
    private function decodeFileAttachments(EmailDraft $emailDraft): array
    {
        return array_map(
            function(array $fileAttachment): array {
                $content = base64_decode($fileAttachment['contentBase64'], strict: true);
                if ($content === false) {
                    throw EmailDraftException::invalidFileAttachment($fileAttachment['fileName']);
                }

                return [
                    'content' => $content,
                    'fileName' => $fileAttachment['fileName'],
                    'mimeType' => $fileAttachment['mimeType'],
                ];
            },
            $emailDraft->getFileAttachments(),
        );
    }

    /**
     * @param list<string> $emailAddresses
     * @return array<string, null>
     */
    private function createAddressList(array $emailAddresses): array
    {
        return array_fill_keys($emailAddresses, null);
    }
}
