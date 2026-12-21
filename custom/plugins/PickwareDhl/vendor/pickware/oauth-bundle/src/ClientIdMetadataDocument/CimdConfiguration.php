<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\ClientIdMetadataDocument;

final class CimdConfiguration
{
    // Longer URLs should be supported, but the `client_id` column is currently limited to 255 characters.
    public const MAX_CLIENT_ID_URL_LENGTH = 255;

    // CIMD draft section 6.6 recommends a 5 KB response-size limit to reduce DoS risk.
    public const MAX_RESPONSE_BODY_BYTES = 5 * 1024;

    // Arbitrary: bounds auth-flow latency because the fetch happens inline during /authorize.
    public const FETCH_TIMEOUT_SECONDS = 5;

    // Arbitrary fallback when the HTTP response does not provide cache freshness information.
    public const DEFAULT_CACHE_TTL_SECONDS = 24 * 60 * 60;

    // Arbitrary lower bound: rejects pathologically short TTLs that would defeat the cache.
    public const MIN_CACHE_TTL_SECONDS = 60 * 60;

    // Arbitrary upper bound: protects against permanently stale documents from misconfigured upstreams.
    public const MAX_CACHE_TTL_SECONDS = 7 * 24 * 60 * 60;

    // RFC 7591 section 3.1 registers OAuth client metadata as JSON.
    public const REQUIRED_CONTENT_TYPE = 'application/json';
}
