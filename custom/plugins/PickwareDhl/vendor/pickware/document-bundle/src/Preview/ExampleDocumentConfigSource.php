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

/**
 * What the dialog of the administration contributes when the shop generates a document, for a preview that has no
 * dialog to ask.
 *
 * A picklist is picked from a warehouse, and its renderer reads the warehouse from the operation rather than from the
 * order. Only the bundle owning the document type knows which value is a sensible one, so it answers here.
 */
interface ExampleDocumentConfigSource
{
    public const SERVICE_TAG = 'pickware_document.example_document_config_source';

    public function getDocumentTypeTechnicalName(): string;

    /**
     * @return array<string, mixed> empty when the shop holds nothing to answer with
     */
    public function getExampleConfig(): array;
}
