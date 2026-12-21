<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Renderer;

use Pickware\PhpStandardLibrary\Text\PdfPrintableText;
use Shopware\Core\Checkout\Document\DocumentConfiguration;
use Shopware\Core\Checkout\Document\Twig\DocumentTemplateRenderer;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * Shopware hands the rendered HTML of its documents to dompdf without a hook in between, so it is folded here. The
 * lowest priority makes this the outermost decorator, so it also folds what other decorators render.
 */
#[AsDecorator(DocumentTemplateRenderer::class, priority: -1000)]
class PdfPrintableTextDocumentTemplateRenderer extends DocumentTemplateRenderer
{
    // HtmlRenderer::FILE_EXTENSION, which does not exist before Shopware 6.7
    private const HTML_FILE_TYPE = 'html';

    public function __construct(
        #[AutowireDecorated]
        private readonly DocumentTemplateRenderer $decorated,
    ) {}

    public function render(
        string $view,
        array $parameters = [],
        ?Context $context = null,
        ?string $salesChannelId = null,
        ?string $languageId = null,
        ?string $locale = null,
    ): string {
        $html = $this->decorated->render($view, $parameters, $context, $salesChannelId, $languageId, $locale);
        $config = $parameters['config'] ?? null;
        if ($config instanceof DocumentConfiguration && ($config->fileType ?? null) === self::HTML_FILE_TYPE) {
            return $html;
        }

        return PdfPrintableText::fold($html);
    }
}
