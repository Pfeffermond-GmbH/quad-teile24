<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Recording;

use Symfony\Component\HttpFoundation\Request;

/**
 * What the entity writes of one activity are recorded as: an entry of the given type, with an action and context that
 * the bundle owning the type interprets.
 */
class AuditLogScope
{
    public const TYPE_API_REQUEST = 'api_request';
    private const TRACEPARENT_PATTERN = '/^[0-9a-f]{2}-([0-9a-f]{32})-[0-9a-f]{16}-[0-9a-f]{2}$/';

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public readonly string $type,
        public readonly ?string $action = null,
        public readonly array $context = [],
        public readonly ?string $traceId = null,
    ) {}

    /**
     * @param array<string, mixed> $context
     */
    public static function forApiRequest(Request $request, array $context = []): self
    {
        return new self(
            type: self::TYPE_API_REQUEST,
            action: $request->attributes->get('_route'),
            context: [
                'httpMethod' => $request->getMethod(),
                ...$context,
            ],
            traceId: self::findTraceId($request),
        );
    }

    public static function findTraceId(Request $request): ?string
    {
        if (preg_match(self::TRACEPARENT_PATTERN, (string) $request->headers->get('traceparent'), $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }
}
