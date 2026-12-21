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

use Pickware\InstallationLibrary\DocumentType\DocumentType;
use Shopware\Core\Checkout\Document\Renderer\AbstractDocumentRenderer;
use Shopware\Core\Checkout\Document\Renderer\DocumentRendererConfig;
use Shopware\Core\Checkout\Document\Renderer\RenderedDocument;
use Shopware\Core\Checkout\Document\Renderer\RendererResult;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Plugin\Exception\DecorationPatternException;

/**
 * Documents of this type are attached to an order as a file, so the shop has nothing to render them from. Shopware
 * still runs an uploaded document through its renderer to create the document the file is attached to, so this one
 * accepts uploads and refuses everything else with a reason the shop operator can act on.
 */
abstract class AbstractAttachedFileDocumentRenderer extends AbstractDocumentRenderer
{
    abstract protected function getDocumentType(): DocumentType;

    public function supports(): string
    {
        return $this->getDocumentType()->getTechnicalName();
    }

    public function render(
        array $operations,
        Context $context,
        DocumentRendererConfig $rendererConfig,
    ): RendererResult {
        $result = new RendererResult();
        foreach ($operations as $orderId => $operation) {
            $orderId = (string) $orderId;
            if (!$operation->isStatic()) {
                $result->addError(
                    $orderId,
                    OrderDocumentTransmissionException::documentIsOnlyAttachedAsFile($this->getDocumentType()),
                );

                continue;
            }

            $documentNumber = (string) ($operation->getConfig()['documentNumber'] ?? '');
            if ($documentNumber === '') {
                $result->addError(
                    $orderId,
                    OrderDocumentTransmissionException::attachedFileDocumentWithoutNumber($this->getDocumentType()),
                );

                continue;
            }

            $result->addSuccess($orderId, new RenderedDocument(
                number: $documentNumber,
                name: $this->getDocumentType()->getFilenamePrefix() . $documentNumber,
                config: $operation->getConfig(),
            ));
        }

        return $result;
    }

    public function getDecorated(): AbstractDocumentRenderer
    {
        throw new DecorationPatternException(self::class);
    }
}
