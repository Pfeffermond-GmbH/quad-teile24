<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\StagedUpload\GraphQl\Resolver;

use LogicException;
use Pickware\GraphqlApiBundle\Controller\StagedUploadController;
use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\GraphqlBundle\Schema\Documentation\GraphQLDescription;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class StagedUploadUploadUrlResolver implements FieldResolver
{
    // Optional because the exposure compiler pass instantiates resolvers without the container to read the schema shape.
    public function __construct(
        private readonly ?UrlGeneratorInterface $urlGenerator = null,
    ) {}

    #[GraphQLDescription('URL to send the file to, as the raw body of a `PUT` request authenticated like any other API request.')]
    public function resolve(Entity $parent, array $arguments, Context $context): string
    {
        if ($this->urlGenerator === null) {
            throw new LogicException('The upload URL can only be resolved by the container-built resolver.');
        }

        return $this->urlGenerator->generate(
            StagedUploadController::UPLOAD_ROUTE_NAME,
            ['stagedUploadId' => $parent->getUniqueIdentifier()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );
    }
}
