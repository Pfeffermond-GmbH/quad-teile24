<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Controller;

use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Document\Model\DocumentTypeDefinition;
use Pickware\DocumentBundle\FlowMail\FlowMailAttachmentSourceRegistry;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class FlowMailAttachmentController
{
    public function __construct(
        private readonly FlowMailAttachmentSourceRegistry $attachmentSourceRegistry,
        private readonly EntityManager $entityManager,
    ) {}

    #[Route(
        path: '/api/_action/pickware-document/flow-mail-attachment-document-types',
        name: 'api.action.pickware-document.flow-mail-attachment-document-types',
        defaults: ['_acl' => ['flow:read']],
        methods: ['GET'],
    )]
    public function getFlowMailAttachmentDocumentTypes(Context $context): JsonResponse
    {
        $documentTypeTechnicalNames = $this->attachmentSourceRegistry->getDocumentTypeTechnicalNames();
        if ($documentTypeTechnicalNames === []) {
            return new JsonResponse([]);
        }

        return new JsonResponse(array_values($this->entityManager->findBy(
            DocumentTypeDefinition::class,
            ['technicalName' => $documentTypeTechnicalNames],
            $context,
        )->getElements()));
    }
}
