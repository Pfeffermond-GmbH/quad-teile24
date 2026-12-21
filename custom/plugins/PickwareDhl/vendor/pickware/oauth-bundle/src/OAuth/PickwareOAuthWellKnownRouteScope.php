<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth;

use Pickware\OAuthBundle\OAuth\Controller\MetadataController;
use Shopware\Core\Framework\Routing\AbstractRouteScope;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\HttpFoundation\Request;

#[Exclude]
class PickwareOAuthWellKnownRouteScope extends AbstractRouteScope
{
    final public const ID = 'pickware-oauth-well-known';

    public function __construct()
    {
        // Keep $allowedPaths assignment in constructor for Shopware 6.6/6.7 property-type compatibility.
        // Shopware registers these as API prefixes that bypass the storefront, so they must not claim all of /.well-known/.
        $this->allowedPaths = [
            ltrim(MetadataController::METADATA_ROUTE_PATH, '/'),
            ltrim(MetadataController::PROTECTED_RESOURCE_METADATA_ROUTE_PATH, '/'),
        ];
    }

    // The core implementation only compares the first path segment, while our allowed paths span several.
    public function isAllowedPath(string $path): bool
    {
        return in_array(trim($path, '/'), $this->allowedPaths, true);
    }

    // Metadata endpoints under /.well-known/ are publicly readable; $allowedPaths restricts this to those routes.
    public function isAllowed(Request $request): bool
    {
        return true;
    }

    public function getId(): string
    {
        return self::ID;
    }
}
