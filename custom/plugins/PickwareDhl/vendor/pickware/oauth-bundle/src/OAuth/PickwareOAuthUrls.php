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

use LogicException;
use Pickware\OAuthBundle\Client\Controller\RegisterController;
use Pickware\OAuthBundle\OAuth\Controller\AuthorizationController;
use Pickware\OAuthBundle\OAuth\Controller\MetadataController;
use Pickware\OAuthBundle\OAuth\Controller\RevokeController;
use Pickware\OAuthBundle\OAuth\Controller\TokenController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Single source of truth for the deployment URLs published via OAuth metadata and JWT claims.
 *
 * The same configured base URL feeds RFC 8414 authorization-server metadata, RFC 9728 protected-
 * resource metadata, and RFC 9068 `iss`/`aud` claims so spec-compliant clients see one canonical
 * identity for this OAuth deployment.
 */
class PickwareOAuthUrls
{
    private const ISSUER_SUFFIX = '/pickware-oauth';

    private readonly string $normalisedBaseUrl;
    private readonly string $originUrl;
    private readonly string $basePath;

    public function __construct(
        #[Autowire(env: 'default:APP_URL:PICKWARE_OAUTH_PUBLIC_URL')]
        string $baseUrl,
    ) {
        // Fail fast so `iss`, `aud`, and metadata URLs come from configuration, not request headers.
        if ($baseUrl === '') {
            throw new LogicException(
                'PICKWARE_OAUTH_PUBLIC_URL or APP_URL must be set to the canonical public URL '
                . 'of the shop (e.g. "https://shop.example.invalid") so that Pickware OAuth can '
                . 'derive the issuer, audience and metadata URLs deterministically.',
            );
        }
        $normalisedBaseUrl = rtrim($baseUrl, '/');
        $parsedBaseUrl = parse_url($normalisedBaseUrl) ?: [];
        $scheme = $parsedBaseUrl['scheme'] ?? null;
        $host = $parsedBaseUrl['host'] ?? null;
        if (!is_string($scheme) || !is_string($host)) {
            throw new LogicException(
                'PICKWARE_OAUTH_PUBLIC_URL or APP_URL must be an absolute URL with scheme and host '
                . '(e.g. "https://shop.example.invalid").',
            );
        }

        $this->normalisedBaseUrl = $normalisedBaseUrl;
        $this->originUrl = sprintf('%s://%s%s', $scheme, $host, isset($parsedBaseUrl['port']) ? ':' . $parsedBaseUrl['port'] : '');
        $this->basePath = isset($parsedBaseUrl['path']) ? rtrim($parsedBaseUrl['path'], '/') : '';
    }

    /** RFC 8414 issuer URL and RFC 9068 `iss` claim. */
    public function getIssuerUrl(): string
    {
        return $this->normalisedBaseUrl . self::ISSUER_SUFFIX;
    }

    /** RFC 9728 protected-resource identifier and RFC 9068 `aud` claim. */
    public function getResourceServerIdentifier(): string
    {
        return $this->normalisedBaseUrl;
    }

    public function getBaseUrl(): string
    {
        return $this->normalisedBaseUrl;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function isSubpathDeployment(): bool
    {
        return $this->getBasePath() !== '';
    }

    /** RFC 8414 `authorization_endpoint`. */
    public function getAuthorizationUrl(): string
    {
        return $this->normalisedBaseUrl . AuthorizationController::ROUTE_PATH;
    }

    /** RFC 8414 `token_endpoint`. */
    public function getTokenUrl(): string
    {
        return $this->normalisedBaseUrl . TokenController::ROUTE_PATH;
    }

    /** RFC 7009 revocation endpoint, published via RFC 8414 metadata. */
    public function getRevocationUrl(): string
    {
        return $this->normalisedBaseUrl . RevokeController::ROUTE_PATH;
    }

    /** RFC 7591 dynamic client registration endpoint. */
    public function getRegistrationUrl(): string
    {
        return $this->normalisedBaseUrl . RegisterController::ROUTE_PATH;
    }

    /** RFC 8414 authorization-server metadata document. */
    public function getAuthorizationServerMetadataUrl(): string
    {
        return $this->normalisedBaseUrl . MetadataController::METADATA_ROUTE_PATH;
    }

    /** RFC 8414 well-known location for issuers with a path component. */
    public function getExternalAuthorizationServerMetadataUrl(): string
    {
        return $this->getOriginUrl() . '/.well-known/oauth-authorization-server' . $this->getBasePath() . self::ISSUER_SUFFIX;
    }

    /** RFC 9728 protected-resource metadata document advertised via `WWW-Authenticate`. */
    public function getProtectedResourceMetadataUrl(): string
    {
        return $this->normalisedBaseUrl . MetadataController::PROTECTED_RESOURCE_METADATA_ROUTE_PATH;
    }

    private function getOriginUrl(): string
    {
        return $this->originUrl;
    }
}
