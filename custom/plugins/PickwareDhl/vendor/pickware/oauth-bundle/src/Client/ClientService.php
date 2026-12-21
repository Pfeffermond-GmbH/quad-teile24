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

use DateTimeImmutable;
use DateTimeInterface;
use DomainException;
use Pickware\DalBundle\EntityManager;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Pickware\OAuthBundle\OAuth\OAuthConfiguration;
use Pickware\OAuthBundle\OAuth\OAuthDiscoveryRedirectWarningBuilder;
use Pickware\OAuthBundle\OAuth\PickwareOAuthScopeRepository;
use Pickware\OAuthBundle\OAuth\PickwareOAuthUrls;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenDefinition;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\User\UserEntity;

class ClientService
{
    /** Keep secrets below bcrypt's 72-byte input limit while still providing 256 bits of entropy. */
    private const CLIENT_SECRET_PLAINTEXT_LENGTH = 64;

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly PickwareOAuthUrls $urls,
        private readonly PickwareOAuthScopeRepository $scopeRepository,
        private readonly OAuthDiscoveryRedirectWarningBuilder $discoveryRedirectWarningBuilder,
    ) {}

    public function generateClientId(): string
    {
        // phpcs:ignore ShopwarePlugins.Functions.NativeHexBinConversion.NoBin2Hex -- Not a UUID conversion
        return 'pckwr_' . bin2hex(random_bytes(16));
    }

    /**
     * Shared by the admin API and the RFC 7591 dynamic client registration endpoint.
     *
     * @return array{id: string, clientId: string, clientSecret: ?string}
     */
    public function createClient(
        ClientMetadata $metadata,
        Context $context,
        ClientRegistrationType $registrationType = ClientRegistrationType::Operator,
    ): array {
        $hasSharedSecret = in_array(
            $metadata->tokenEndpointAuthMethod,
            OAuthConfiguration::TOKEN_ENDPOINT_AUTH_METHODS_REQUIRING_CLIENT_SECRET,
            true,
        );

        $clientId = $this->generateClientId();
        $plaintextSecret = null;
        $clientSecretHash = null;

        if ($hasSharedSecret) {
            $secret = $this->generateSecret();
            $plaintextSecret = $secret['plaintext'];
            $clientSecretHash = $secret['hash'];
        }

        $id = Uuid::randomHex();
        $this->entityManager->create(
            PickwareOAuthClientDefinition::class,
            [
                [
                    'id' => $id,
                    'name' => $metadata->clientName,
                    'clientId' => $clientId,
                    'clientSecretHash' => $clientSecretHash,
                    'redirectUris' => $metadata->redirectUris,
                    'allowedScopes' => $metadata->allowedScopes,
                    'isActive' => true,
                    'tokenEndpointAuthMethod' => $metadata->tokenEndpointAuthMethod,
                    'jwksUri' => $metadata->jwksUri,
                    'tokenEndpointAuthSigningAlg' => $metadata->tokenEndpointAuthSigningAlg,
                    'registrationType' => $registrationType,
                    'softwareId' => $metadata->softwareId,
                    'softwareVersion' => $metadata->softwareVersion,
                    'logoUri' => $metadata->logoUri,
                    'clientUri' => $metadata->clientUri,
                    'tosUri' => $metadata->tosUri,
                    'policyUri' => $metadata->policyUri,
                    'contacts' => $metadata->contacts,
                ],
            ],
            $context,
        );

        return [
            'id' => $id,
            'clientId' => $clientId,
            'clientSecret' => $plaintextSecret,
        ];
    }

    /** @return array{plaintext: string, hash: string} */
    public function generateSecret(): array
    {
        // phpcs:ignore ShopwarePlugins.Functions.NativeHexBinConversion.NoBin2Hex -- Not a UUID conversion
        $plaintext = bin2hex(random_bytes(self::CLIENT_SECRET_PLAINTEXT_LENGTH / 2));

        return [
            'plaintext' => $plaintext,
            'hash' => password_hash($plaintext, PASSWORD_BCRYPT),
        ];
    }

    /** @throws DomainException when the client has no shared secret to rotate. */
    public function regenerateSecret(string $clientId, Context $context): string
    {
        /** @var PickwareOAuthClientEntity $client */
        $client = $this->entityManager->findByPrimaryKey(
            PickwareOAuthClientDefinition::class,
            $clientId,
            $context,
        );

        if (!$client->hasSharedSecret()) {
            throw new DomainException('Cannot regenerate secret for a client without a shared secret.');
        }

        $secret = $this->generateSecret();

        $this->entityManager->update(
            PickwareOAuthClientDefinition::class,
            [
                [
                    'id' => $clientId,
                    'clientSecretHash' => $secret['hash'],
                ],
            ],
            $context,
        );

        return $secret['plaintext'];
    }

    /**
     * Builds the operator-facing OAuth configuration from the same canonical URLs as the AS metadata document.
     *
     * @return array{
     *     name: string,
     *     baseUrl: string,
     *     grantType: string,
     *     authorizationUrl: string,
     *     accessTokenUrl: string,
     *     revocationUrl: string,
     *     clientId: string,
     *     tokenAuthMethod: string,
     *     scopes: list<string>,
     *     metadataUrl: string,
     *     discoveryRedirectWarning: ?array{externalMetadataUrl: string, servedMetadataUrl: string, nginxRule: string, apacheRule: string},
     * }
     */
    public function buildClientUsage(string $clientId, Context $context): array
    {
        /** @var PickwareOAuthClientEntity $client */
        $client = $this->entityManager->findByPrimaryKey(
            PickwareOAuthClientDefinition::class,
            $clientId,
            $context,
        );

        return [
            'name' => $client->getName(),
            'baseUrl' => $this->urls->getBaseUrl(),
            'grantType' => 'Authorization Code (with PKCE)',
            'authorizationUrl' => $this->urls->getAuthorizationUrl(),
            'accessTokenUrl' => $this->urls->getTokenUrl(),
            'revocationUrl' => $this->urls->getRevocationUrl(),
            'clientId' => $client->getClientId(),
            'tokenAuthMethod' => $client->getTokenEndpointAuthMethod(),
            'scopes' => array_values(array_intersect(
                $client->getAllowedScopes(),
                $this->scopeRepository->getRecognizedScopes(),
            )),
            'metadataUrl' => $this->urls->getAuthorizationServerMetadataUrl(),
            'discoveryRedirectWarning' => $this->discoveryRedirectWarningBuilder->build(),
        ];
    }

    /**
     * @return list<array{
     *     userId: string,
     *     username: string,
     *     firstName: string,
     *     lastName: string,
     *     email: string,
     *     scopes: list<string>,
     *     authorizedAt: ?string,
     * }>
     */
    public function listAuthorizedUsers(string $clientId, Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('pickwareOAuthClientId', $clientId));
        $criteria->addFilter(new EqualsFilter('revokedAt', null));
        $criteria->addFilter(new RangeFilter(
            'expiresAt',
            ['gt' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM)],
        ));
        $criteria->addAssociation('user');

        $tokens = $this->entityManager->findBy(
            PickwareOAuthRefreshTokenDefinition::class,
            $criteria,
            $context,
        );

        $usersById = [];
        /** @var PickwareOAuthRefreshTokenEntity $token */
        foreach ($tokens as $token) {
            $user = $token->getUser();
            if (!$user instanceof UserEntity) {
                continue;
            }

            $userId = $user->getId();
            if (!isset($usersById[$userId])) {
                $usersById[$userId] = [
                    'userId' => $userId,
                    'username' => $user->getUsername(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'email' => $user->getEmail(),
                    'scopes' => [],
                    'authorizedAt' => $token->getCreatedAt(),
                ];
            }

            $usersById[$userId]['scopes'] = array_values(array_unique(array_merge(
                $usersById[$userId]['scopes'],
                $token->getScopes(),
            )));

            $tokenCreatedAt = $token->getCreatedAt();
            $aggregatedAt = $usersById[$userId]['authorizedAt'];
            if ($tokenCreatedAt !== null && ($aggregatedAt === null || $tokenCreatedAt < $aggregatedAt)) {
                $usersById[$userId]['authorizedAt'] = $tokenCreatedAt;
            }
        }

        return array_map(
            static fn(array $entry) => [
                'userId' => $entry['userId'],
                'username' => $entry['username'],
                'firstName' => $entry['firstName'],
                'lastName' => $entry['lastName'],
                'email' => $entry['email'],
                'scopes' => $entry['scopes'],
                'authorizedAt' => $entry['authorizedAt']?->format(DateTimeInterface::ATOM),
            ],
            array_values($usersById),
        );
    }
}
