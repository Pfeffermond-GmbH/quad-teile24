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

use LogicException;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Resolves the Shopware Context from the current HTTP request.
 * This relies on Shopware's ContextResolverListener having set the context on the request attributes
 * before controller/tool execution.
 */
class ShopwareContextResolver
{
    public function __construct(
        private readonly RequestStack $requestStack,
    ) {}

    public function getContext(): Context
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            throw new LogicException('No current request available while resolving Shopware Context.');
        }

        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        if (!$context instanceof Context) {
            throw new LogicException('No Shopware Context found on the current request.');
        }

        return $context;
    }

    /**
     * The context of the calling admin API user or integration, for deriving permissions from its privileges.
     *
     * `Context::isAllowed()` grants every privilege to any source other than the admin API, such as the system source, so
     * deriving permissions from another context would grant them all. The MCP route accepts admin API callers only, which
     * this keeps true for whatever else may come to call the tools.
     */
    public function getAdminApiContext(): Context
    {
        $context = $this->getContext();
        if (!$context->getSource() instanceof AdminApiSource) {
            throw new LogicException(sprintf(
                'Permissions are derived from an admin API caller only, but the current request comes from a %s.',
                $context->getSource()::class,
            ));
        }

        return $context;
    }
}
