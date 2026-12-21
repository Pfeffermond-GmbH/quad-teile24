<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle\Field;

use Exception;
use Pickware\DalBundle\WriteValidationError;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSource;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;

class PriceDefinitionValidationException extends Exception implements JsonApiErrorsSerializable, WriteValidationError
{
    public function __construct(private readonly JsonApiErrors $jsonApiErrors)
    {
        parent::__construct($jsonApiErrors->getThrowableMessage());
    }

    public function serializeToJsonApiErrors(): JsonApiErrors
    {
        return $this->jsonApiErrors;
    }

    public static function quantityPriceDefinitionWithoutTaxRuleList(string $pointer): LocalizableJsonApiError
    {
        return new LocalizableJsonApiError([
            'title' => [
                'en' => 'Invalid tax rules',
                'de' => 'Ungültige Steuerregeln',
            ],
            'detail' => [
                'en' => 'The tax rules of a price definition of type "quantity" must be a list. Pass an empty list for a price without taxes.',
                'de' => 'Die Steuerregeln einer Preisdefinition vom Typ "quantity" müssen eine Liste sein. Übergib eine leere Liste für einen Preis ohne Steuern.',
            ],
            'source' => new JsonApiErrorSource(['pointer' => $pointer]),
        ]);
    }
}
