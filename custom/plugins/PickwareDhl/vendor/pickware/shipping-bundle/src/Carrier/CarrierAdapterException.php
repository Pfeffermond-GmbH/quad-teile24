<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier;

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Throwable;

class CarrierAdapterException extends Exception implements JsonApiErrorSerializable
{
    private JsonApiError $jsonApiError;

    public function __construct(JsonApiError $jsonApiError, ?Throwable $previous = null)
    {
        $this->jsonApiError = $jsonApiError;
        parent::__construct($this->jsonApiError->getDetail(), 0, $previous);
    }

    /**
     * @param list<string> $items
     */
    protected static function createMissingEuProductIdentifiersError(array $items): JsonApiError
    {
        $itemList = implode(', ', array_map(fn(string $item): string => sprintf("'%s'", $item), $items));

        return new LocalizableJsonApiError([
            'title' => [
                'de' => 'Produktkennungen für den EU-Zoll fehlen',
                'en' => 'Product identifiers for EU customs missing',
            ],
            'detail' => [
                'de' => sprintf(
                    'Für Sendungen an Privatkunden in der EU verlangt der Zoll für jeden Artikel eine Produktnummer '
                        . 'und eine Herstellernummer. Mindestens eine davon fehlt bei: %s.',
                    $itemList,
                ),
                'en' => sprintf(
                    'For shipments to private customers in the EU, customs require a product number and a '
                        . 'manufacturer number for every item. At least one of them is missing for: %s.',
                    $itemList,
                ),
            ],
            'meta' => ['items' => $items],
        ]);
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }
}
