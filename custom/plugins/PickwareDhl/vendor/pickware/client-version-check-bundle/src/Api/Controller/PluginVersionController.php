<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ClientVersionCheckBundle\Api\Controller;

use Pickware\DalBundle\EntityManager;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\ContainsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Plugin\PluginDefinition;
use Shopware\Core\Framework\Plugin\PluginEntity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class PluginVersionController
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    #[Route(
        path: '/api/_action/pickware-client-version-check/plugin-versions',
        name: 'api.action.pickware-client-version-check.plugin-versions',
        methods: ['GET'],
    )]
    public function getPickwarePluginVersions(Context $context): JsonResponse
    {
        $criteria = new Criteria();
        $criteria->addFilter(new ContainsFilter('composerName', 'pickware/'));
        $criteria->addFilter(new EqualsFilter('active', true));

        $plugins = $this->entityManager->findBy(PluginDefinition::class, $criteria, $context);

        $versions = [];
        /** @var PluginEntity $plugin */
        foreach ($plugins as $plugin) {
            $versions[$plugin->getComposerName()] = $plugin->getVersion();
        }

        return new JsonResponse($versions);
    }
}
