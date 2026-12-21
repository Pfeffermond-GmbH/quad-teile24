<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\UpsellNudgingBundle\TrialRequest;

use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class TrialRequestNotAuthorizedException extends TrialRequestException
{
    public static function onlyAdminsMayRequestTrial(): self
    {
        return new self(new LocalizableJsonApiError([
            'title' => [
                'en' => 'Only administrators may request a free trial.',
                'de' => 'Nur Administratoren dürfen eine kostenlose Testphase anfragen.',
            ],
            'detail' => [
                'en' => 'Requesting a free trial requires an administrator account.',
                'de' => 'Für die Anfrage einer kostenlosen Testphase ist ein Administrator-Konto erforderlich.',
            ],
        ]));
    }
}
