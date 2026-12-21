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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * An e-mail the chat drafted, as the user edited it before sending.
 *
 * @phpstan-type DocumentAttachment array{documentType: string, documentId: string}
 * @phpstan-type FileAttachment array{fileName: string, mimeType: string, contentBase64: string}
 */
#[Exclude]
class EmailDraft
{
    /**
     * @param list<string> $to
     * @param list<string> $cc
     * @param list<string> $bcc
     * @param list<DocumentAttachment> $documentAttachments
     * @param list<FileAttachment> $fileAttachments
     */
    public function __construct(
        private readonly ?string $salesChannelId,
        private readonly array $to,
        private readonly array $cc,
        private readonly array $bcc,
        private readonly string $subject,
        private readonly string $body,
        private readonly array $documentAttachments,
        private readonly array $fileAttachments,
    ) {}

    /**
     * @param array{
     *     salesChannelId: ?string,
     *     to: list<string>,
     *     cc: list<string>,
     *     bcc: list<string>,
     *     subject: string,
     *     body: string,
     *     attachments: list<array{type: 'document', documentType: string, documentId: string}|array{type: 'file', fileName: string, mimeType: string, contentBase64: string}>,
     * } $emailDraft
     */
    public static function fromArray(array $emailDraft): self
    {
        $documentAttachments = [];
        $fileAttachments = [];
        foreach ($emailDraft['attachments'] as $attachment) {
            if ($attachment['type'] === 'document') {
                $documentAttachments[] = [
                    'documentType' => $attachment['documentType'],
                    'documentId' => $attachment['documentId'],
                ];
            } else {
                $fileAttachments[] = [
                    'fileName' => $attachment['fileName'],
                    'mimeType' => $attachment['mimeType'],
                    'contentBase64' => $attachment['contentBase64'],
                ];
            }
        }

        return new self(
            salesChannelId: $emailDraft['salesChannelId'],
            to: $emailDraft['to'],
            cc: $emailDraft['cc'],
            bcc: $emailDraft['bcc'],
            subject: $emailDraft['subject'],
            body: $emailDraft['body'],
            documentAttachments: $documentAttachments,
            fileAttachments: $fileAttachments,
        );
    }

    public function getSalesChannelId(): ?string
    {
        return $this->salesChannelId;
    }

    /**
     * @return list<string>
     */
    public function getTo(): array
    {
        return $this->to;
    }

    /**
     * @return list<string>
     */
    public function getCc(): array
    {
        return $this->cc;
    }

    /**
     * @return list<string>
     */
    public function getBcc(): array
    {
        return $this->bcc;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * @return list<DocumentAttachment>
     */
    public function getDocumentAttachments(): array
    {
        return $this->documentAttachments;
    }

    /**
     * @return list<FileAttachment>
     */
    public function getFileAttachments(): array
    {
        return $this->fileAttachments;
    }

    /**
     * @return list<string>
     */
    public function getRecipients(): array
    {
        return [
            ...$this->to,
            ...$this->cc,
            ...$this->bcc,
        ];
    }

    public function getRecipientCount(): int
    {
        return count($this->getRecipients());
    }
}
