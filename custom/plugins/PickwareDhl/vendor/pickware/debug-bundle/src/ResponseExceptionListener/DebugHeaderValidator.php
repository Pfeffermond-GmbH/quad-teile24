<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DebugBundle\ResponseExceptionListener;

use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\Request;

class DebugHeaderValidator
{
    private const DEBUG_HEADER = 'X-Pickware-Show-Trace';

    public function isDebugRequestedByAdmin(Request $request): bool
    {
        if (!$request->headers->has(self::DEBUG_HEADER)) {
            return false;
        }

        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        if (!($context instanceof Context)) {
            return false;
        }

        $source = $context->getSource();

        return $source instanceof AdminApiSource && $source->isAdmin();
    }
}
