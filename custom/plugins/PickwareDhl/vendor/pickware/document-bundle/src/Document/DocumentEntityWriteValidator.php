<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Document;

use Pickware\DalBundle\EntityPreWriteValidationEvent;
use Pickware\DalBundle\EntityPreWriteValidationEventDispatcher;
use Pickware\DalBundle\EntityWriteValidationEventDispatcher;
use Pickware\DocumentBundle\Document\Model\DocumentDefinition;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSource;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\WriteCommand;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * This class ensures that a document's deep link code has a valid length.
 * New documents must use 50 characters. Existing documents with 32 characters (legacy) are still accepted on update.
 */
class DocumentEntityWriteValidator implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            EntityPreWriteValidationEventDispatcher::getEventName(DocumentDefinition::ENTITY_NAME) => 'onPreWriteValidation',
        ];
    }

    /**
     * @param object $event
     */
    public function onPreWriteValidation($event): void
    {
        if (!($event instanceof EntityPreWriteValidationEvent)) {
            // The subscriber is probably instantiated in its old version (with the Shopware PreWriteValidationEvent) in
            // the container and will be updated on the next container rebuild (next request). Early return.
            return;
        }

        $documentCommands = array_values(array_filter(
            $event->getCommands(),
            fn(WriteCommand $command) => !($command instanceof DeleteCommand),
        ));

        $errors = $this->getDeepLinkCodeErrors($documentCommands);

        if (count($errors) === 0) {
            return;
        }

        throw new DocumentValidationException($errors);
    }

    /**
     * Checks every value of the deepLinkCode properties of the $documentCommands. For insert commands, only the
     * current length is accepted. For update commands, both the current and legacy lengths are accepted.
     *
     * @param WriteCommand[] $documentCommands
     */
    private function getDeepLinkCodeErrors(array $documentCommands): JsonApiErrors
    {
        $errors = new JsonApiErrors();
        foreach ($documentCommands as $documentCommand) {
            $payload = $documentCommand->getPayload();
            $isUpdate = $documentCommand->getEntityExistence()->exists();
            if ($isUpdate && !isset($payload['deep_link_code'])) {
                // Update without a change of the deepLinkCode
                continue;
            }

            $validLengths = $isUpdate ? [
                DocumentDefinition::DEEP_LINK_CODE_LENGTH,
                DocumentDefinition::DEEP_LINK_CODE_LENGTH_LEGACY,
            ] : [DocumentDefinition::DEEP_LINK_CODE_LENGTH];

            if (in_array(mb_strlen($payload['deep_link_code']), $validLengths, true)) {
                continue;
            }

            $errors->addError(new LocalizableJsonApiError([
                'code' => EntityWriteValidationEventDispatcher::ENTITY_WRITE_VALIDATION_ERROR_CODE,
                'title' => [
                    'en' => 'Invalid deep link code',
                    'de' => 'Ungültiger Deep-Link-Code',
                ],
                'detail' => $isUpdate ? $this->getInvalidDeepLinkCodeLengthOnUpdateDetail() : $this->getInvalidDeepLinkCodeLengthOnInsertDetail(),
                'source' => new JsonApiErrorSource([
                    'pointer' => $documentCommand->getPath() . '/deepLinkCode',
                ]),
            ]));
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    private function getInvalidDeepLinkCodeLengthOnInsertDetail(): array
    {
        return [
            'en' => sprintf(
                'The length of the property "deepLinkCode" must be %d characters.',
                DocumentDefinition::DEEP_LINK_CODE_LENGTH,
            ),
            'de' => sprintf(
                'Die Länge der Eigenschaft "deepLinkCode" muss %d Zeichen betragen.',
                DocumentDefinition::DEEP_LINK_CODE_LENGTH,
            ),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getInvalidDeepLinkCodeLengthOnUpdateDetail(): array
    {
        return [
            'en' => sprintf(
                'The length of the property "deepLinkCode" must be either %d or %d characters.',
                DocumentDefinition::DEEP_LINK_CODE_LENGTH,
                DocumentDefinition::DEEP_LINK_CODE_LENGTH_LEGACY,
            ),
            'de' => sprintf(
                'Die Länge der Eigenschaft "deepLinkCode" muss entweder %d oder %d Zeichen betragen.',
                DocumentDefinition::DEEP_LINK_CODE_LENGTH,
                DocumentDefinition::DEEP_LINK_CODE_LENGTH_LEGACY,
            ),
        ];
    }
}
