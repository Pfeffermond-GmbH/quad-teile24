<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Retention;

/**
 * Lets a bundle have the documents of its document types deleted once their retention period is over.
 */
interface DocumentRetentionPolicyProvider
{
    public const SERVICE_TAG = 'pickware_document.document_retention_policy_provider';

    /**
     * @return list<DocumentRetentionPolicy>
     */
    public function getDocumentRetentionPolicies(): array;
}
