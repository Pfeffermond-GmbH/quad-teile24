<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\Request;

class McpRateLimitKeyResolver
{
    public function resolve(Request $request): string
    {
        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        $source = $context instanceof Context ? $context->getSource() : null;
        if ($source instanceof AdminApiSource) {
            if ($source->getIntegrationId() !== null) {
                return 'integration-' . $source->getIntegrationId();
            }

            if ($source->getUserId() !== null) {
                return 'user-' . $source->getUserId();
            }
        }

        $accessTokenId = $request->attributes->getString(PlatformRequest::ATTRIBUTE_OAUTH_ACCESS_TOKEN_ID);
        if ($accessTokenId !== '') {
            return 'access-token-' . $accessTokenId;
        }

        return 'client-ip-' . ($request->getClientIp() ?? 'unknown');
    }
}
