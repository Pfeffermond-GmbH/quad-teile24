<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\OrderDocument;

use LogicException;
use Pickware\DocumentBundle\Renderer\DomPdfRenderer;
use function Pickware\ShopwareExtensionsBundle\VersionCheck\minimumShopwareVersion;
use Shopware\Core\Checkout\Document\Renderer\RenderedDocument;

class OrderDocumentRenderer
{
    public function __construct(
        private readonly ?DomPdfRenderer $pdfRenderer = null,
    ) {}

    /**
     * @param array<string, mixed> $config
     */
    public function createRenderedDocument(
        string $number,
        string $name,
        string $fileExtension,
        array $config,
        string $html,
    ): RenderedDocument {
        if (minimumShopwareVersion('6.7')) {
            $renderedDocument = new RenderedDocument(
                number: $number,
                name: $name,
                fileExtension: $fileExtension,
                config: $config,
            );

            if ($this->pdfRenderer === null) {
                throw new LogicException('Rendering an order document requires the document-bundle.');
            }
            $renderedDocument->setContent($this->pdfRenderer->render($renderedDocument, $html));
        } else {
            $renderedDocument = new RenderedDocument(
                // @phpstan-ignore argument.unknown (Shopware 6.6 signature of the RenderedDocument constructor)
                html: $html,
                number: $number,
                name: $name,
                fileExtension: $fileExtension,
                config: $config,
            );
        }

        return $renderedDocument;
    }
}
