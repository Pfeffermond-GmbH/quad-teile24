<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Flow;

use DateTimeInterface;
use JsonSerializable;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Traversable;
use UnitEnum;

class FlowPayloadFactory
{
    private const MAX_SERIALIZATION_DEPTH = 10;

    /**
     * @return array<string, mixed>
     */
    public function createFromFlow(StorableFlow $flow): array
    {
        $data = $flow->data();
        unset($data['salesChannelContext']);

        return [
            'id' => $flow->getFlowState()->flowId,
            'trigger' => $flow->getName(),
            'payload' => $this->createSerializablePayload($data, $flow->stored()),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $stored
     */
    private function createSerializablePayload(array $data, array $stored): mixed
    {
        return $this->toSerializableArray($data, 0, $stored);
    }

    private function toSerializableValue(mixed $value, int $depth = 0): mixed
    {
        if ($depth > self::MAX_SERIALIZATION_DEPTH) {
            return '[maximum-depth-exceeded]';
        }

        if ($value === null || is_scalar($value)) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_RFC3339_EXTENDED);
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value instanceof Entity) {
            return [
                'id' => $value->getUniqueIdentifier(),
                'entityName' => $value->getApiAlias(),
            ];
        }

        if ($value instanceof JsonSerializable) {
            return $this->toSerializableValue($value->jsonSerialize(), $depth + 1);
        }

        if ($value instanceof Traversable) {
            return $this->toSerializableValue(iterator_to_array($value), $depth + 1);
        }

        if (is_array($value)) {
            return $this->toSerializableArray($value, $depth + 1);
        }

        return [
            'class' => $value::class,
        ];
    }

    /**
     * @param array<array-key, mixed> $value
     * @param null|array<array-key, mixed> $storedFallback
     */
    private function toSerializableArray(array $value, int $depth, ?array $storedFallback = null): mixed
    {
        if ($depth > self::MAX_SERIALIZATION_DEPTH) {
            return '[maximum-depth-exceeded]';
        }

        $serialized = [];
        foreach ($value as $key => $item) {
            $hasStoredFallback = $storedFallback !== null && array_key_exists($key, $storedFallback);
            $storedItem = $hasStoredFallback ? $storedFallback[$key] : null;
            if (is_array($item)) {
                $itemStoredFallback = is_array($storedItem) ? $storedItem : null;
                $serialized[$key] = $this->toSerializableArray($item, $depth + 1, $itemStoredFallback);

                continue;
            }

            $serializedItem = $this->toSerializableValue($item, $depth + 1);
            if ($hasStoredFallback && $this->isClassOnlySerialization($serializedItem)) {
                $serialized[$key] = $this->toSerializableValue($storedItem, $depth + 1);

                continue;
            }

            $serialized[$key] = $serializedItem;
        }

        return $serialized;
    }

    private function isClassOnlySerialization(mixed $value): bool
    {
        return is_array($value)
            && count($value) === 1
            && array_key_exists('class', $value);
    }
}
