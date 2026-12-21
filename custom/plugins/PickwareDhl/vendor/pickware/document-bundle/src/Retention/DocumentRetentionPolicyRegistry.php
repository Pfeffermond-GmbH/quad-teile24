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

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class DocumentRetentionPolicyRegistry
{
    /**
     * @param iterable<DocumentRetentionPolicyProvider> $documentRetentionPolicyProviders
     */
    public function __construct(
        #[AutowireIterator(DocumentRetentionPolicyProvider::SERVICE_TAG)]
        private readonly iterable $documentRetentionPolicyProviders,
    ) {}

    /**
     * @return list<DocumentRetentionPolicy>
     */
    public function getDocumentRetentionPolicies(): array
    {
        $documentRetentionPolicies = [];
        foreach ($this->documentRetentionPolicyProviders as $documentRetentionPolicyProvider) {
            array_push($documentRetentionPolicies, ...$documentRetentionPolicyProvider->getDocumentRetentionPolicies());
        }

        return $documentRetentionPolicies;
    }
}
