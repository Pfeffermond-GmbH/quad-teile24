<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Attribution;

use Pickware\ShopwareExtensionsBundle\Context\ContextExtension;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Context\SystemSource;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;
use Symfony\Component\HttpFoundation\Request;

class AttributionResolver
{
    private const EXTENSION_KEY = 'pickwareAuditLogAttribution';

    /**
     * @param iterable<AttributionContributor> $contributors
     */
    public function __construct(
        #[TaggedIterator(AttributionContributor::TAG_NAME)]
        private readonly iterable $contributors,
    ) {}

    public function attachToRequestContext(Request $request): void
    {
        $context = ContextExtension::findFromRequest($request);
        if ($context === null) {
            return;
        }
        $attribution = $this->deriveFromContextSource($context);
        if ($attribution === null) {
            return;
        }
        foreach ($this->contributors as $contributor) {
            $attribution = $contributor->contribute($attribution, $request, $context);
        }
        $context->addExtension(self::EXTENSION_KEY, $attribution);
    }

    // A context built outside the request (message queue, createDefaultContext()) keeps its source but loses the via.
    public function findAttribution(Context $context): ?Attribution
    {
        $attribution = $context->getExtension(self::EXTENSION_KEY);
        if ($attribution instanceof Attribution) {
            return $attribution;
        }

        return $this->deriveFromContextSource($context);
    }

    private function deriveFromContextSource(Context $context): ?Attribution
    {
        $source = $context->getSource();
        if ($source instanceof AdminApiSource) {
            return new Attribution($this->deriveActorFromAdminApiSource($source), null);
        }
        if ($source instanceof SystemSource) {
            return new Attribution(Actor::system(), null);
        }

        return null;
    }

    private function deriveActorFromAdminApiSource(AdminApiSource $source): Actor
    {
        $userId = $source->getUserId();
        if ($userId !== null) {
            return Actor::user($userId);
        }
        $integrationId = $source->getIntegrationId();
        if ($integrationId !== null) {
            return Actor::integration($integrationId);
        }

        return Actor::system();
    }
}
