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

use InvalidArgumentException;
use JsonException;
use LogicException;
use Pickware\GraphqlBundle\Exposure\KeysetColumn;
use Pickware\GraphqlBundle\Exposure\KeysetDirection;
use Pickware\PhpStandardLibrary\Json\Json;

/**
 * Cursor codec for the auto-generated keyset Connection.
 *
 * The wire format is base64url-encoded JSON with a one-byte version
 * prefix so a future format change is detectable. Payload shape:
 *
 *     {
 *       "t": "Product",
 *       "s": [{"f": "createdAt", "d": "DESC"}, {"f": "id", "d": "ASC"}],
 *       "v": ["2026-05-13T08:00:00+00:00", "01HZ..."]
 *     }
 *
 * `s` is included so the resolver can detect cursors minted against a
 * different (older) keyset spec and reject them as `BAD_REQUEST` instead
 * of silently producing a wrong page; `t` is included so cursors cannot
 * be replayed against a Connection of a different type.
 *
 * @implements CursorCodec<KeysetCursorState>
 */
final class KeysetCursorCodec implements CursorCodec
{
    private const PREFIX = 'pk1:';

    /**
     * Hard upper bound on encoded cursor length. Sane keyset cursors
     * (3-5 small scalar columns + type name) are well under 1 KB; this
     * limit prevents a hostile caller from forcing the codec to base64-
     * decode and JSON-parse arbitrarily large input.
     */
    private const MAX_ENCODED_CURSOR_LENGTH = 4096;

    public function encode(mixed $state): Cursor
    {
        if (!$state instanceof KeysetCursorState) {
            throw new InvalidArgumentException(sprintf(
                'KeysetCursorCodec expects a %s, got %s.',
                KeysetCursorState::class,
                get_debug_type($state),
            ));
        }

        $valuesInOrder = [];
        foreach ($state->sort as $column) {
            if (!array_key_exists($column->field, $state->values)) {
                throw new InvalidArgumentException(sprintf(
                    'Keyset cursor value for "%s" is missing.',
                    $column->field,
                ));
            }
            $valuesInOrder[] = self::ensureScalarOrNull($column->field, $state->values[$column->field]);
        }

        $sort = [];
        foreach ($state->sort as $column) {
            $sort[] = [
                'f' => $column->field,
                'd' => $column->direction->value,
            ];
        }

        $payload = self::PREFIX . self::jsonEncode([
            't' => $state->typeName,
            's' => $sort,
            'v' => $valuesInOrder,
        ]);

        return new Cursor(self::base64UrlEncode($payload));
    }

    public function decode(Cursor $cursor): KeysetCursorState
    {
        if (mb_strlen($cursor->encoded, '8bit') > self::MAX_ENCODED_CURSOR_LENGTH) {
            throw new InvalidCursorException(sprintf(
                'Keyset cursor exceeds the maximum supported length of %d characters.',
                self::MAX_ENCODED_CURSOR_LENGTH,
            ));
        }

        $decoded = self::base64UrlDecode($cursor->encoded);
        if ($decoded === null || !str_starts_with($decoded, self::PREFIX)) {
            throw new InvalidCursorException('Cursor does not look like a keyset cursor produced by the GraphQL bundle.');
        }

        $json = mb_substr($decoded, mb_strlen(self::PREFIX, '8bit'), null, '8bit');
        try {
            $payload = Json::decodeToArray($json, depth: 16);
        } catch (JsonException $e) {
            throw new InvalidCursorException('Keyset cursor payload is not valid JSON.', 0, $e);
        }

        if (!is_array($payload)) {
            throw new InvalidCursorException('Keyset cursor payload must decode to a JSON object.');
        }

        $typeName = $payload['t'] ?? null;
        $sortRaw = $payload['s'] ?? null;
        $valuesRaw = $payload['v'] ?? null;
        if (!is_string($typeName) || $typeName === '') {
            throw new InvalidCursorException('Keyset cursor is missing a non-empty type name.');
        }
        if (!is_array($sortRaw) || $sortRaw === []) {
            throw new InvalidCursorException('Keyset cursor is missing a non-empty sort spec.');
        }
        if (!is_array($valuesRaw) || count($valuesRaw) !== count($sortRaw)) {
            throw new InvalidCursorException('Keyset cursor value list does not match the sort spec length.');
        }

        $columns = [];
        $values = [];
        foreach ($sortRaw as $index => $entry) {
            if (!is_array($entry)) {
                throw new InvalidCursorException('Keyset cursor sort entry must be an object.');
            }
            $field = $entry['f'] ?? null;
            $direction = $entry['d'] ?? null;
            if (!is_string($field) || $field === '') {
                throw new InvalidCursorException('Keyset cursor sort entry is missing a non-empty field name.');
            }
            if ($direction !== 'ASC' && $direction !== 'DESC') {
                throw new InvalidCursorException('Keyset cursor sort entry direction must be ASC or DESC.');
            }
            $columns[] = new KeysetColumn($field, KeysetDirection::from($direction));

            $value = $valuesRaw[$index];
            if ($value !== null && !is_scalar($value)) {
                throw new InvalidCursorException(sprintf(
                    'Keyset cursor value for "%s" must be scalar or null, got %s.',
                    $field,
                    get_debug_type($value),
                ));
            }
            $values[$field] = $value;
        }

        return new KeysetCursorState($typeName, $columns, $values);
    }

    /**
     * @param scalar|null $value
     * @return scalar|null
     */
    private static function ensureScalarOrNull(string $field, mixed $value): mixed
    {
        if ($value !== null && !is_scalar($value)) {
            throw new InvalidArgumentException(sprintf(
                'Keyset cursor value for "%s" must be scalar or null, got %s.',
                $field,
                get_debug_type($value),
            ));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function jsonEncode(array $payload): string
    {
        try {
            return Json::stringify($payload, JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw new LogicException('Keyset cursor state could not be JSON-encoded.', 0, $e);
        }
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
