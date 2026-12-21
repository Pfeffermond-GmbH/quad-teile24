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
use Shopware\Core\Framework\DataAbstractionLayer\DataAbstractionLayerException as ShopwareDataAbstractionLayerException;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\FieldSerializer\AbstractFieldSerializer;
use Shopware\Core\Framework\DataAbstractionLayer\Write\DataStack\KeyValuePair;
use Shopware\Core\Framework\DataAbstractionLayer\Write\EntityExistence;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteParameterBag;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\NotNull;

#[AutoconfigureTag('shopware.field_serializer')]
class PhpEnumFieldSerializer extends AbstractFieldSerializer
{
    public function encode(
        Field $field,
        EntityExistence $existence,
        KeyValuePair $data,
        WriteParameterBag $parameters,
    ): Generator {
        if (!$field instanceof PhpEnumField) {
            throw ShopwareDataAbstractionLayerException::invalidSerializerField(PhpEnumField::class, $field);
        }

        $value = $data->getValue();
        if (is_a($value, $field->getEnumName())) {
            yield $field->getStorageName() => $value->value;

            return;
        }

        $this->validateIfNeeded($field, $existence, $data, $parameters);

        yield $field->getStorageName() => $value === null ? null : ($field->getEnumName())::from($value)->value;
    }

    public function decode(Field $field, mixed $value): mixed
    {
        if (!$field instanceof PhpEnumField) {
            throw ShopwareDataAbstractionLayerException::invalidSerializerField(PhpEnumField::class, $field);
        }

        if ($value === null) {
            return null;
        }

        return ($field->getEnumName())::from($value);
    }

    protected function getConstraints(Field $field): array
    {
        if (!$field instanceof PhpEnumField) {
            throw ShopwareDataAbstractionLayerException::invalidSerializerField(PhpEnumField::class, $field);
        }

        return [
            new NotNull(),
            new Choice([
                'multiple' => false,
                'choices' => array_column(($field->getEnumName())::cases(), 'value'),
                'message' => 'The value {{ value }} is not a valid choice. Allowed values are {{ choices }}.',
            ]),
        ];
    }
}
