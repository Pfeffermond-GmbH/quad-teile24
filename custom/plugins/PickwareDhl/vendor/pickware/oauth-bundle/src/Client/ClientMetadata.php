<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class ClientMetadata
{
    /**
     * @param list<string> $redirectUris
     * @param list<string> $grantTypes
     * @param list<string> $responseTypes
     * @param list<string> $allowedScopes
     * @param list<string>|null $contacts
     */
    public function __construct(
        public readonly array $redirectUris,
        public readonly string $tokenEndpointAuthMethod,
        public readonly array $grantTypes,
        public readonly array $responseTypes,
        public readonly string $clientName,
        public readonly array $allowedScopes,
        public readonly ?string $scope = null,
        public readonly ?string $softwareId = null,
        public readonly ?string $softwareVersion = null,
        public readonly ?string $logoUri = null,
        public readonly ?string $clientUri = null,
        public readonly ?string $tosUri = null,
        public readonly ?string $policyUri = null,
        public readonly ?array $contacts = null,
        public readonly ?string $jwksUri = null,
        public readonly ?string $tokenEndpointAuthSigningAlg = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toResponseArray(): array
    {
        return array_filter(
            [
                'redirect_uris' => $this->redirectUris,
                'token_endpoint_auth_method' => $this->tokenEndpointAuthMethod,
                'grant_types' => $this->grantTypes,
                'response_types' => $this->responseTypes,
                'client_name' => $this->clientName,
                'scope' => $this->scope,
                'software_id' => $this->softwareId,
                'software_version' => $this->softwareVersion,
                'logo_uri' => $this->logoUri,
                'client_uri' => $this->clientUri,
                'tos_uri' => $this->tosUri,
                'policy_uri' => $this->policyUri,
                'contacts' => $this->contacts,
                'jwks_uri' => $this->jwksUri,
                'token_endpoint_auth_signing_alg' => $this->tokenEndpointAuthSigningAlg,
            ],
            static fn(mixed $value): bool => $value !== null,
        );
    }
}
