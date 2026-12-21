<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\MailTemplate\Controller;

use Pickware\ShopwareMailBundle\MailTemplate\MailTemplateRestorer;
use Pickware\ValidationBundle\Annotation\JsonParameterAsUuid;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class MailTemplateController
{
    public function __construct(private readonly MailTemplateRestorer $mailTemplateRestorer) {}

    #[Route(
        path: '/api/_action/pickware-shopware-mail/restore',
        methods: ['POST'],
        defaults: ['_acl' => ['mail_templates.editor']],
    )]
    public function restore(
        #[JsonParameterAsUuid] string $mailTemplateId,
        Context $context,
    ): Response {
        $this->mailTemplateRestorer->restoreById($mailTemplateId, $context);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
