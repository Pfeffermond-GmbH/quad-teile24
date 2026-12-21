<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\MailTemplate\Exception;

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[Exclude]
#[WithHttpStatus(404)]
class ShopwareMailBundleException extends Exception implements JsonApiErrorSerializable
{
    public function __construct(private readonly JsonApiError $jsonApiError)
    {
        parent::__construct($jsonApiError->getDetail());
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }

    public static function backupNotFoundForMailTemplateId(string $mailTemplateId): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'de' => 'Sicherung der E-Mail-Vorlage nicht gefunden',
                'en' => 'Mail template backup not found',
            ],
            'detail' => [
                'de' => sprintf(
                    'Es wurde keine Sicherung für die E-Mail-Vorlage mit der ID "%s" gefunden.',
                    $mailTemplateId,
                ),
                'en' => sprintf(
                    'No mail template backup found for the mail template with the ID "%s".',
                    $mailTemplateId,
                ),
            ],
            'meta' => ['mailTemplateId' => $mailTemplateId],
        ]));
    }
}
