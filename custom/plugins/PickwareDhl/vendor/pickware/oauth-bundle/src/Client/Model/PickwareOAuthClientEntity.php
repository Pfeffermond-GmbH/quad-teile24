<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client\Model;

use DateTimeInterface;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\OAuth\OAuthConfiguration;
use Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model\PickwareOAuthAuthorizationCodeCollection;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class PickwareOAuthClientEntity extends Entity
{
    use EntityIdTrait;

    protected string $name;
    protected string $clientId;
    protected ?string $clientSecretHash = null;

    /** @var list<string> */
    protected array $redirectUris;

    /** @var list<string> */
    protected array $allowedScopes;

    protected bool $isActive;
    protected string $tokenEndpointAuthMethod;
    protected ?string $jwksUri = null;
    protected ?string $tokenEndpointAuthSigningAlg = null;
    protected ClientRegistrationType $registrationType = ClientRegistrationType::Operator;
    protected ?string $cimdDocumentHash = null;
    protected ?DateTimeInterface $cimdLastFetchedAt = null;
    protected ?string $softwareId = null;
    protected ?string $softwareVersion = null;
    protected ?string $logoUri = null;
    protected ?string $clientUri = null;
    protected ?string $tosUri = null;
    protected ?string $policyUri = null;

    /** @var list<string>|null */
    protected ?array $contacts = null;

    protected ?PickwareOAuthAuthorizationCodeCollection $authorizationCodes = null;
    protected ?PickwareOAuthRefreshTokenCollection $refreshTokens = null;

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function setClientId(string $clientId): void
    {
        $this->clientId = $clientId;
    }

    public function getClientSecretHash(): ?string
    {
        return $this->clientSecretHash;
    }

    public function setClientSecretHash(?string $clientSecretHash): void
    {
        $this->clientSecretHash = $clientSecretHash;
    }

    /**
     * @return list<string>
     */
    public function getRedirectUris(): array
    {
        return $this->redirectUris;
    }

    /**
     * @param list<string> $redirectUris
     */
    public function setRedirectUris(array $redirectUris): void
    {
        $this->redirectUris = $redirectUris;
    }

    /**
     * @return list<string>
     */
    public function getAllowedScopes(): array
    {
        return $this->allowedScopes;
    }

    /**
     * @param list<string> $allowedScopes
     */
    public function setAllowedScopes(array $allowedScopes): void
    {
        $this->allowedScopes = $allowedScopes;
    }

    public function getIsActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    public function getTokenEndpointAuthMethod(): string
    {
        return $this->tokenEndpointAuthMethod;
    }

    public function setTokenEndpointAuthMethod(string $tokenEndpointAuthMethod): void
    {
        $this->tokenEndpointAuthMethod = $tokenEndpointAuthMethod;
    }

    public function isConfidential(): bool
    {
        return in_array($this->tokenEndpointAuthMethod, OAuthConfiguration::CONFIDENTIAL_TOKEN_ENDPOINT_AUTH_METHODS, true);
    }

    public function hasSharedSecret(): bool
    {
        return in_array($this->tokenEndpointAuthMethod, OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHODS_REQUIRING_CLIENT_SECRET, true);
    }

    public function usesNoClientAuthentication(): bool
    {
        return $this->tokenEndpointAuthMethod === OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_NONE;
    }

    public function usesPrivateKeyJwt(): bool
    {
        return $this->tokenEndpointAuthMethod === OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHOD_PRIVATE_KEY_JWT;
    }

    public function getJwksUri(): ?string
    {
        return $this->jwksUri;
    }

    public function setJwksUri(?string $jwksUri): void
    {
        $this->jwksUri = $jwksUri;
    }

    public function getTokenEndpointAuthSigningAlg(): ?string
    {
        return $this->tokenEndpointAuthSigningAlg;
    }

    public function setTokenEndpointAuthSigningAlg(?string $tokenEndpointAuthSigningAlg): void
    {
        $this->tokenEndpointAuthSigningAlg = $tokenEndpointAuthSigningAlg;
    }

    public function getRegistrationType(): ClientRegistrationType
    {
        return $this->registrationType;
    }

    public function setRegistrationType(ClientRegistrationType $registrationType): void
    {
        $this->registrationType = $registrationType;
    }

    public function getCimdDocumentHash(): ?string
    {
        return $this->cimdDocumentHash;
    }

    public function setCimdDocumentHash(?string $cimdDocumentHash): void
    {
        $this->cimdDocumentHash = $cimdDocumentHash;
    }

    public function getCimdLastFetchedAt(): ?DateTimeInterface
    {
        return $this->cimdLastFetchedAt;
    }

    public function setCimdLastFetchedAt(?DateTimeInterface $cimdLastFetchedAt): void
    {
        $this->cimdLastFetchedAt = $cimdLastFetchedAt;
    }

    public function getSoftwareId(): ?string
    {
        return $this->softwareId;
    }

    public function setSoftwareId(?string $softwareId): void
    {
        $this->softwareId = $softwareId;
    }

    public function getSoftwareVersion(): ?string
    {
        return $this->softwareVersion;
    }

    public function setSoftwareVersion(?string $softwareVersion): void
    {
        $this->softwareVersion = $softwareVersion;
    }

    public function getLogoUri(): ?string
    {
        return $this->logoUri;
    }

    public function setLogoUri(?string $logoUri): void
    {
        $this->logoUri = $logoUri;
    }

    public function getClientUri(): ?string
    {
        return $this->clientUri;
    }

    public function setClientUri(?string $clientUri): void
    {
        $this->clientUri = $clientUri;
    }

    public function getTosUri(): ?string
    {
        return $this->tosUri;
    }

    public function setTosUri(?string $tosUri): void
    {
        $this->tosUri = $tosUri;
    }

    public function getPolicyUri(): ?string
    {
        return $this->policyUri;
    }

    public function setPolicyUri(?string $policyUri): void
    {
        $this->policyUri = $policyUri;
    }

    /**
     * @return list<string>|null
     */
    public function getContacts(): ?array
    {
        return $this->contacts;
    }

    /**
     * @param list<string>|null $contacts
     */
    public function setContacts(?array $contacts): void
    {
        $this->contacts = $contacts;
    }

    public function getAuthorizationCodes(): PickwareOAuthAuthorizationCodeCollection
    {
        if ($this->authorizationCodes === null) {
            throw new AssociationNotLoadedException('authorizationCodes', $this);
        }

        return $this->authorizationCodes;
    }

    public function setAuthorizationCodes(PickwareOAuthAuthorizationCodeCollection $authorizationCodes): void
    {
        $this->authorizationCodes = $authorizationCodes;
    }

    public function getRefreshTokens(): PickwareOAuthRefreshTokenCollection
    {
        if ($this->refreshTokens === null) {
            throw new AssociationNotLoadedException('refreshTokens', $this);
        }

        return $this->refreshTokens;
    }

    public function setRefreshTokens(PickwareOAuthRefreshTokenCollection $refreshTokens): void
    {
        $this->refreshTokens = $refreshTokens;
    }
}
