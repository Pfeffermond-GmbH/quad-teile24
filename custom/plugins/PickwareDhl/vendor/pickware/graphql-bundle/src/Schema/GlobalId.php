<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Relay-style global ID codec used by the auto-generated `Node` interface
 * A global ID is the URL-safe base64 encoding of `"<TypeName>:<id>"`,
 * where the type name MUST match the GraphQL type registered for the entity
 * via {@see GraphQLTypeNameResolver}.
 *
 * The codec deliberately accepts ids that contain `:` themselves (e.g. UUIDs
 * with no colons in practice, but the spec is unrestrictive) and only splits
 * on the first separator so future ID schemes do not break decoding.
 */
#[Exclude]
final class GlobalId
{
    private function __construct() {}

    public static function encode(string $typeName, string $internalId): string
    {
        if ($typeName === '') {
            throw new InvalidArgumentException('Global ID type name must not be empty.');
        }
        if ($internalId === '') {
            throw new InvalidArgumentException('Global ID internal id must not be empty.');
        }

        return self::base64UrlEncode($typeName . ':' . $internalId);
    }

    /**
     * @return array{typeName: string, id: string}
     */
    public static function decode(string $globalId): array
    {
        $decoded = self::base64UrlDecode($globalId);
        if ($decoded === false) {
            throw new InvalidGlobalIdException('Global ID is not valid base64.');
        }

        $separatorPosition = mb_strpos($decoded, ':');
        if ($separatorPosition === false || $separatorPosition === 0 || $separatorPosition === mb_strlen($decoded) - 1) {
            throw new InvalidGlobalIdException('Global ID payload must be "<TypeName>:<id>".');
        }

        return [
            'typeName' => mb_substr($decoded, 0, $separatorPosition),
            'id' => mb_substr($decoded, $separatorPosition + 1),
        ];
    }

    private static function base64UrlEncode(string $payload): string
    {
        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $payload): string|false
    {
        $padded = str_pad(strtr($payload, '-_', '+/'), (int) (ceil(mb_strlen($payload) / 4) * 4), '=');

        return base64_decode($padded, true);
    }
}
