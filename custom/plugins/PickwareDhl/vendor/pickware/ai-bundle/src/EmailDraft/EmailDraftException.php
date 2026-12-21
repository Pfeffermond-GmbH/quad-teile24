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

use Exception;
use Pickware\AiBundle\Mcp\Document\DocumentContentsException;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Throwable;

/**
 * Why the shop did not send an e-mail draft: either it refuses the draft as the user submitted it, or the draft could
 * not be checked or sent, which is never the draft's fault.
 */
class EmailDraftException extends Exception implements JsonApiErrorsSerializable
{
    private function __construct(
        private readonly JsonApiErrors $jsonApiErrors,
        private readonly bool $isRejectionOfTheDraft,
        private readonly bool $isSendingDisabled,
        ?Throwable $previous,
    ) {
        parent::__construct($jsonApiErrors->getThrowableMessage(), 0, $previous);
    }

    public function serializeToJsonApiErrors(): JsonApiErrors
    {
        return $this->jsonApiErrors;
    }

    public function isRejectionOfTheDraft(): bool
    {
        return $this->isRejectionOfTheDraft;
    }

    public function isSendingDisabled(): bool
    {
        return $this->isSendingDisabled;
    }

    public static function sendingDisabled(): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Sending e-mails not available',
                    'de' => 'Senden von E-Mails nicht verfügbar',
                ],
                'detail' => [
                    'en' => 'E-mails drafted in the Pickware AI chat cannot be sent from this shop.',
                    'de' => 'In diesem Shop können im Pickware AI Chat entworfene E-Mails nicht gesendet werden.',
                ],
            ]),
        ]), true, true, null);
    }

    /**
     * Shopware's mail service gave up on the e-mail without an exception, which it reports to its own log.
     */
    public static function notSent(): self
    {
        return new self(new JsonApiErrors([
            new JsonApiError([
                'title' => 'E-mail not sent',
                'detail' => 'Shopware did not send the e-mail draft. Its mail log names the reason.',
            ]),
        ]), false, false, null);
    }

    public static function tooManyRecipients(int $recipientCount, int $maximumRecipientCount): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Too many recipients',
                    'de' => 'Zu viele Empfänger',
                ],
                'detail' => [
                    'en' => sprintf('The e-mail has %d recipients, but it can be sent to at most %d.', $recipientCount, $maximumRecipientCount),
                    'de' => sprintf('Die E-Mail hat %d Empfänger, sie kann aber an höchstens %d gesendet werden.', $recipientCount, $maximumRecipientCount),
                ],
                'meta' => [
                    'recipientCount' => $recipientCount,
                    'maximumRecipientCount' => $maximumRecipientCount,
                ],
            ]),
        ]), true, false, null);
    }

    public static function customerAddressedWithoutSalesChannel(string $emailAddress): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'E-mail to a customer without a sales channel',
                    'de' => 'E-Mail an einen Kunden ohne Verkaufskanal',
                ],
                'detail' => [
                    'en' => sprintf('"%s" is a customer, and an e-mail to a customer is sent as one of their sales channels, but this draft has none. Ask the assistant to draft the e-mail to the customer again.', $emailAddress),
                    'de' => sprintf('"%s" ist ein Kunde, und eine E-Mail an einen Kunden wird über einen seiner Verkaufskanäle gesendet, dieser Entwurf hat aber keinen. Bitte den Assistenten, die E-Mail an den Kunden erneut zu entwerfen.', $emailAddress),
                ],
                'meta' => ['emailAddress' => $emailAddress],
            ]),
        ]), true, false, null);
    }

    public static function customerAddressedInAnotherSalesChannel(string $emailAddress, string $salesChannelId): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'E-mail to a customer of another sales channel',
                    'de' => 'E-Mail an einen Kunden eines anderen Verkaufskanals',
                ],
                'detail' => [
                    'en' => sprintf('"%s" is a customer of another sales channel than the one this e-mail is sent as. Send an e-mail to this customer separately, and ask the assistant to draft it.', $emailAddress),
                    'de' => sprintf('"%s" ist Kunde eines anderen Verkaufskanals als des Verkaufskanals, über den diese E-Mail gesendet wird. Sende diesem Kunden eine eigene E-Mail und bitte den Assistenten, sie zu entwerfen.', $emailAddress),
                ],
                'meta' => [
                    'emailAddress' => $emailAddress,
                    'salesChannelId' => $salesChannelId,
                ],
            ]),
        ]), true, false, null);
    }

    public static function invalidFileAttachment(string $fileName): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Invalid attachment',
                    'de' => 'Ungültiger Anhang',
                ],
                'detail' => [
                    'en' => sprintf('The content of the attachment "%s" is not valid Base64.', $fileName),
                    'de' => sprintf('Der Inhalt des Anhangs "%s" ist kein gültiges Base64.', $fileName),
                ],
                'meta' => ['fileName' => $fileName],
            ]),
        ]), true, false, null);
    }

    public static function attachmentsTooLarge(int $sizeInBytes, int $maximumSizeInBytes): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Attachments too large',
                    'de' => 'Anhänge zu groß',
                ],
                'detail' => [
                    'en' => sprintf('The attachments are %.1f MiB in total, but an e-mail can carry at most %.1f MiB.', $sizeInBytes / 1024 / 1024, $maximumSizeInBytes / 1024 / 1024),
                    'de' => sprintf('Die Anhänge sind zusammen %.1f MiB groß, eine E-Mail kann aber höchstens %.1f MiB enthalten.', $sizeInBytes / 1024 / 1024, $maximumSizeInBytes / 1024 / 1024),
                ],
                'meta' => [
                    'sizeInBytes' => $sizeInBytes,
                    'maximumSizeInBytes' => $maximumSizeInBytes,
                ],
            ]),
        ]), true, false, null);
    }

    public static function documentAttachmentNotLoadable(string $documentId, DocumentContentsException $previous): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'title' => [
                    'en' => 'Attachment not available',
                    'de' => 'Anhang nicht verfügbar',
                ],
                'detail' => [
                    'en' => sprintf('An attached document cannot be loaded: %s Remove it from the e-mail or ask the assistant for another one.', $previous->getMessage()),
                    'de' => sprintf('Ein angehängtes Dokument kann nicht geladen werden (%s). Entferne es aus der E-Mail oder bitte den Assistenten um ein anderes.', $previous->getMessage()),
                ],
                'meta' => ['documentId' => $documentId],
            ]),
        ]), true, false, $previous);
    }
}
