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

use Generator;
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\FieldSerializer\FieldSerializerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\FieldSerializer\PriceDefinitionFieldSerializer as ShopwarePriceDefinitionFieldSerializer;
use Shopware\Core\Framework\DataAbstractionLayer\Write\DataStack\KeyValuePair;
use Shopware\Core\Framework\DataAbstractionLayer\Write\EntityExistence;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteParameterBag;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Shopware stores a quantity price definition without tax rules that `QuantityPriceDefinition::fromArray()` cannot read.
 */
#[AutoconfigureTag('shopware.field_serializer')]
class PriceDefinitionFieldSerializer implements FieldSerializerInterface
{
    public function __construct(
        #[Autowire(service: ShopwarePriceDefinitionFieldSerializer::class)]
        private readonly FieldSerializerInterface $shopwarePriceDefinitionFieldSerializer,
    ) {}

    public function normalize(Field $field, array $data, WriteParameterBag $parameters): array
    {
        return $this->shopwarePriceDefinitionFieldSerializer->normalize($field, $data, $parameters);
    }

    public function encode(
        Field $field,
        EntityExistence $existence,
        KeyValuePair $data,
        WriteParameterBag $parameters,
    ): Generator {
        $priceDefinition = Json::decodeToArray(Json::stringify($data->getValue()));
        $taxRules = $priceDefinition['taxRules'] ?? null;
        if (
            ($priceDefinition['type'] ?? null) === QuantityPriceDefinition::TYPE
            && !(is_array($taxRules) && array_is_list($taxRules))
        ) {
            throw new PriceDefinitionValidationException(new JsonApiErrors([
                PriceDefinitionValidationException::quantityPriceDefinitionWithoutTaxRuleList(
                    $parameters->getPath() . '/' . $data->getKey() . '/taxRules',
                ),
            ]));
        }

        yield from $this->shopwarePriceDefinitionFieldSerializer->encode($field, $existence, $data, $parameters);
    }

    public function decode(Field $field, mixed $value): mixed
    {
        return $this->shopwarePriceDefinitionFieldSerializer->decode($field, $value);
    }
}
