<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Attribution;

use Pickware\AuditLogBundle\Attribution\Attribution;
use Pickware\AuditLogBundle\Attribution\AttributionContributor;
use Pickware\AuditLogBundle\Attribution\Via;
use Pickware\DalBundle\EntityManager;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\OAuth\PickwareOAuthClientIdResolver;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\Request;

class OAuthClientAttributionContributor implements AttributionContributor
{
    public const VIA_TYPE = 'pickware_oauth_client';

    public function __construct(
        private readonly PickwareOAuthClientIdResolver $pickwareOAuthClientIdResolver,
        private readonly EntityManager $entityManager,
    ) {}

    public function contribute(Attribution $attribution, Request $request, Context $context): Attribution
    {
        $clientId = $this->pickwareOAuthClientIdResolver->resolveClientId($request);
        if ($clientId === null) {
            return $attribution;
        }

        $client = $this->entityManager->findOneBy(
            PickwareOAuthClientDefinition::class,
            ['clientId' => $clientId],
            $context,
        );

        return $attribution->withVia(new Via(self::VIA_TYPE, $client?->getId()));
    }
}
