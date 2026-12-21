<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Pagination;

use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use LogicException;
use Pickware\GraphqlBundle\Exposure\KeysetSpec;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;

/**
 * Reads the keyset cursor values from a hydrated DAL entity.
 *
 * Datetime values are serialized in Shopware's storage format
 * (`Y-m-d H:i:s.v`) so they survive the cursor's JSON envelope and
 * round-trip into DAL filters. The storage format keeps the millisecond
 * precision of `DATETIME(3)` columns — a second-precision format (e.g.
 * ATOM) would truncate the page-boundary value and silently skip rows
 * that share the boundary's wall-clock second.
 */
final readonly class KeysetCursorValueReader
{
    /**
     * @return array<string, scalar|null>
     */
    public function read(Entity $entity, KeysetSpec $spec): array
    {
        $values = [];
        foreach ($spec->columns as $column) {
            $raw = $entity->get($column->field);
            $values[$column->field] = self::normalize($column->field, $raw);
        }

        return $values;
    }

    /**
     * @return scalar|null
     */
    private static function normalize(string $field, mixed $raw): mixed
    {
        if ($raw === null || is_scalar($raw)) {
            return $raw;
        }
        if ($raw instanceof DateTimeInterface) {
            // The storage format carries no UTC offset, so normalize first.
            return DateTimeImmutable::createFromInterface($raw)
                ->setTimezone(new DateTimeZone('UTC'))
                ->format(Defaults::STORAGE_DATE_TIME_FORMAT);
        }
        if ($raw instanceof BackedEnum) {
            return $raw->value;
        }

        throw new LogicException(sprintf(
            'Keyset column "%s" must hydrate to a scalar, null, DateTimeInterface or BackedEnum, got %s.',
            $field,
            get_debug_type($raw),
        ));
    }
}
