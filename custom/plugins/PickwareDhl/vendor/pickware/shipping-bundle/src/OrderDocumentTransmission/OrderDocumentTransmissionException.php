<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\OrderDocumentTransmission;

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\InstallationLibrary\DocumentType\DocumentType;

class OrderDocumentTransmissionException extends Exception implements JsonApiErrorSerializable
{
    public function __construct(private readonly JsonApiError $jsonApiError)
    {
        parent::__construct($jsonApiError->getDetail());
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }

    public static function orderDocumentNotFound(string $orderDocumentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Dokument nicht gefunden',
                'en' => 'Document not found',
            ],
            'detail' => [
                'de' => 'Ein Dokument, das mit dem Versandetikett übertragen werden soll, wurde in der Bestellung nicht '
                    . 'gefunden. Lade die Seite neu.',
                'en' => 'A document to be transmitted with the shipping label was not found in the order. Reload the '
                    . 'page.',
            ],
        ]));
    }

    public static function orderDocumentHasNoFile(string $orderDocumentId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Dokument ohne Datei',
                'en' => 'Document without file',
            ],
            'detail' => [
                'de' => 'Ein Dokument, das mit dem Versandetikett übertragen werden soll, hat keine Datei. Erzeuge es '
                    . 'in der Bestellung neu oder lade seine Datei hoch.',
                'en' => 'A document to be transmitted with the shipping label has no file. Generate it in the order '
                    . 'again or upload its file.',
            ],
        ]));
    }

    public static function documentIsOnlyAttachedAsFile(DocumentType $documentType): self
    {
        $documentTypeNames = $documentType->getTranslations();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Dokument kann nicht erzeugt werden',
                'en' => 'Document cannot be generated',
            ],
            'detail' => [
                'de' => sprintf('Der Shop erzeugt keine Dokumente vom Typ „%s“. Lade die Datei stattdessen in der Bestellung als eigenes Dokument hoch oder hänge sie mit der Flow-Builder-Aktion „Datei als Dokument an Bestellung anhängen“ an.', $documentTypeNames['de-DE']),
                'en' => sprintf('The shop does not generate documents of the type "%s". Upload the file as a custom document in the order instead, or attach it with the Flow Builder action "Attach file to order as document".', $documentTypeNames['en-GB']),
            ],
        ]));
    }

    public static function attachedFileDocumentWithoutNumber(DocumentType $documentType): self
    {
        $documentTypeNames = $documentType->getTranslations();

        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Dokumentnummer fehlt',
                'en' => 'Document number missing',
            ],
            'detail' => [
                'de' => sprintf('Ein hochgeladenes Dokument vom Typ „%s“ braucht eine Dokumentnummer. Lade es in der Bestellung erneut mit einer Dokumentnummer hoch.', $documentTypeNames['de-DE']),
                'en' => sprintf('An uploaded document of the type "%s" needs a document number. Upload it in the order again with a document number.', $documentTypeNames['en-GB']),
            ],
        ]));
    }
}
