<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client\Model;

use Pickware\HttpUtils\JsonApi\JsonApiErrorSource;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;

class PickwareOAuthClientError
{
    public static function fieldCannotBeChanged(string $propertyName, string $writePath): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'Field cannot be changed',
                'de' => 'Feld kann nicht geändert werden',
            ],
            'detail' => [
                'en' => sprintf('The %s field cannot be changed.', $propertyName),
                'de' => sprintf('Das Feld %s kann nicht geändert werden.', $propertyName),
            ],
            'source' => new JsonApiErrorSource(['pointer' => $writePath . '/' . $propertyName]),
            'meta' => [
                'propertyName' => $propertyName,
            ],
        ]);
    }

    public static function invalidClientMetadata(string $reason, string $propertyName, string $writePath): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'Invalid client metadata',
                'de' => 'Ungültige Client-Metadaten',
            ],
            // ClientMetadataValidator produces its reasons in English only, so both languages carry the same text.
            'detail' => [
                'en' => $reason,
                'de' => $reason,
            ],
            'source' => new JsonApiErrorSource(['pointer' => $writePath . '/' . $propertyName]),
        ]);
    }
}
