<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Preview;

use Shopware\Core\Checkout\Document\Renderer\RenderedDocument;
use Shopware\Core\Framework\Context;

/**
 * Everything about a document type that is needed to show what its documents look like, and to recognize one while it
 * renders.
 *
 * Shopware answers both for the documents of an order: `DocumentGenerator::preview()` renders an example against an
 * order of the shop, and the generator knows which type it is rendering. Several Pickware documents describe something
 * else entirely — a quote belongs to a quote, a supplier order to a supplier order — and are rendered by the bundle
 * that owns them, where nothing announces the type. That bundle answers here instead.
 */
interface DocumentPreviewSource
{
    public const SERVICE_TAG = 'pickware_document.preview_source';

    public function getDocumentTypeTechnicalName(): string;

    /**
     * The twig template the documents of this type are rendered from. Whoever customizes a document recognizes it by
     * this template while it renders.
     */
    public function getDocumentTemplate(): string;

    /**
     * @param string|null $salesChannelId the sales channel the example should belong to, ignored by a document type
     *                                    that has none
     *
     * @return RenderedDocument|null null when the shop holds nothing to render an example from
     */
    public function renderPreview(?string $salesChannelId, Context $context): ?RenderedDocument;
}
