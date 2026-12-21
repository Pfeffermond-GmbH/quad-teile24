<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\GraphQl\Resolver;

use Pickware\DocumentBundle\Document\Model\DocumentEntity;
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use TheCodingMachine\GraphQLite\Annotations\Cost;

final class ShippingLabelDocumentsResolver implements FieldResolver
{
    public const EAGER_LOAD = ['documents'];

    // Nullable so the EntityExposureCompilerPass can instantiate the resolver with `new`; DI provides it at runtime.
    public function __construct(private readonly ?UrlGeneratorInterface $urlGenerator = null) {}

    /**
     * @return list<array{documentType: string, fileName: ?string, downloadUrl: string}>
     */
    #[Cost(complexity: 1)]
    public function resolve(Entity $parent, array $arguments, Context $context): array
    {
        if ($this->urlGenerator === null || !$parent instanceof ShipmentEntity) {
            return [];
        }

        return array_values($parent->getDocuments()->map(
            fn(DocumentEntity $document) => [
                'documentType' => $document->getDocumentTypeTechnicalName(),
                'fileName' => $document->getFileName(),
                'downloadUrl' => $this->urlGenerator->generate(
                    'api.action.pickware-document.contents',
                    [
                        'documentId' => $document->getId(),
                        'deepLinkCode' => $document->getDeepLinkCode(),
                    ],
                ),
            ],
        ));
    }
}
