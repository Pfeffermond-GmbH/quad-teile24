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

class OAuthDiscoveryRedirectWarningBuilder
{
    public function __construct(
        private readonly PickwareOAuthUrls $urls,
    ) {}

    /** @return ?array{externalMetadataUrl: string, servedMetadataUrl: string, nginxRule: string, apacheRule: string} */
    public function build(): ?array
    {
        if (!$this->urls->isSubpathDeployment()) {
            return null;
        }

        $externalMetadataUrl = $this->urls->getExternalAuthorizationServerMetadataUrl();
        $servedMetadataUrl = $this->urls->getAuthorizationServerMetadataUrl();
        $externalPath = $this->getPathFromUrl($externalMetadataUrl);
        $servedPath = $this->getPathFromUrl($servedMetadataUrl);

        return [
            'externalMetadataUrl' => $externalMetadataUrl,
            'servedMetadataUrl' => $servedMetadataUrl,
            'nginxRule' => sprintf("location = %s {\n    return 302 %s;\n}", $externalPath, $servedPath),
            'apacheRule' => sprintf("<IfModule mod_alias.c>\n    Redirect 302 %s %s\n</IfModule>", $externalPath, $servedPath),
        ];
    }

    private function getPathFromUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) ? $path : '/';
    }
}
