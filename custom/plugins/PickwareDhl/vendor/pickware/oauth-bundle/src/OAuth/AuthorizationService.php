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

use DateTimeImmutable;
use DateTimeInterface;
use GuzzleHttp\Psr7\Query;
use GuzzleHttp\Psr7\Uri;
use League\OAuth2\Server\CryptTrait;
use Pickware\DalBundle\EntityManager;
use Pickware\OAuthBundle\Client\ClientMetadataValidator;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Pickware\OAuthBundle\OAuth\Exception\AuthorizationRequestException;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class AuthorizationService
{
    use CryptTrait;

    public function __construct(
        private readonly PickwareOAuthClientRepository $clientRepository,
        private readonly PickwareOAuthAuthCodeRepository $authCodeRepository,
        private readonly ClientMetadataValidator $clientMetadataValidator,
        private readonly EntityManager $entityManager,
        #[Autowire(param: 'kernel.secret')]
        string $encryptionKey,
    ) {
        $this->setEncryptionKey($encryptionKey);
    }

    public function findActiveClientByClientId(string $clientIdString): ?PickwareOAuthClientEntity
    {
        $client = $this->clientRepository->loadClient($clientIdString);

        if ($client === null || !$client->getIsActive()) {
            return null;
        }

        return $client;
    }

    /**
     * @throws AuthorizationRequestException
     */
    public function validateAuthorizationRequest(
        string $clientIdString,
        string $responseType,
        string $redirectUri,
        string $codeChallenge,
        string $codeChallengeMethod,
    ): PickwareOAuthClientEntity {
        if ($clientIdString === '') {
            throw AuthorizationRequestException::invalidRequest('The client_id parameter is required.');
        }

        if ($responseType !== 'code') {
            throw AuthorizationRequestException::unsupportedResponseType('The response_type parameter must be "code".');
        }

        if ($redirectUri === '') {
            throw AuthorizationRequestException::invalidRequest('The redirect_uri is not registered for this client.');
        }

        if ($codeChallenge === '' || $codeChallengeMethod === '') {
            throw AuthorizationRequestException::invalidRequest(
                'The code_challenge and code_challenge_method parameters are required.',
            );
        }

        if ($codeChallengeMethod !== 'S256') {
            throw AuthorizationRequestException::invalidRequest('The code_challenge_method must be S256.');
        }

        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $codeChallenge)) {
            throw AuthorizationRequestException::invalidRequest(
                'The code_challenge must be a valid Base64URL-encoded SHA-256 hash.',
            );
        }

        $client = $this->findActiveClientByClientId($clientIdString);
        if ($client === null) {
            throw AuthorizationRequestException::invalidRequest('The client_id is invalid or the client is not active.');
        }

        if (!$this->clientMetadataValidator->isRegisteredRedirectUri($redirectUri, $client->getRedirectUris())) {
            throw AuthorizationRequestException::invalidRequest('The redirect_uri is not registered for this client.');
        }

        return $client;
    }

    /**
     * Builds the consent payload that the UI renders after validating the authorization request.
     * Note: we deliberately do *not* reject the request when `scope` contains entries that are
     * outside the client's `allowedScopes`. RFC 6749 §3.3 explicitly permits the authorization
     * server to "fully or partially ignore the scope requested by the client", and we surface
     * the partial grant in the consent UI instead.
     *
     * @return array<string, mixed>
     * @throws AuthorizationRequestException
     */
    public function buildConsentPayload(
        string $clientIdString,
        string $responseType,
        string $redirectUri,
        string $scope,
        string $codeChallenge,
        string $codeChallengeMethod,
    ): array {
        $client = $this->validateAuthorizationRequest(
            $clientIdString,
            $responseType,
            $redirectUri,
            $codeChallenge,
            $codeChallengeMethod,
        );

        $requestedScopes = $this->clientMetadataValidator->normalizeScopeString($scope);

        return [
            'clientName' => $client->getName(),
            'clientId' => $client->getClientId(),
            'scopes' => $requestedScopes,
            'allowedScopes' => $this->clientMetadataValidator->normalizeScopes($client->getAllowedScopes()),
            'redirectUri' => $redirectUri,
            'clientCreatedAt' => $client->getCreatedAt()?->format(DateTimeInterface::ATOM),
            'registrationType' => $client->getRegistrationType()->value,
            'softwareId' => $client->getSoftwareId(),
            'softwareVersion' => $client->getSoftwareVersion(),
            'logoUri' => $client->getLogoUri(),
            'clientUri' => $client->getClientUri(),
            'tosUri' => $client->getTosUri(),
            'policyUri' => $client->getPolicyUri(),
            'contacts' => $client->getContacts(),
        ];
    }

    /**
     * @param list<string>|null $grantedScopes
     * @return list<string>
     */
    public function resolveGrantedScopes(
        PickwareOAuthClientEntity $client,
        string $scope,
        ?array $grantedScopes,
    ): array {
        $requestedScopes = $this->clientMetadataValidator->normalizeScopeString($scope);
        $grantableScopes = array_values(array_intersect(
            $requestedScopes,
            $this->clientMetadataValidator->normalizeScopes($client->getAllowedScopes()),
        ));

        if (!is_array($grantedScopes)) {
            return $grantableScopes;
        }

        return array_values(array_intersect($grantedScopes, $grantableScopes));
    }

    /**
     * Issues a fresh authorization code: persists a revocation row and returns the encrypted
     * code that the redirect URL hands back to the client. The encrypted payload remains
     * authoritative for expiry, scopes, redirect URI, and PKCE — the DAL row only supports
     * revocation lookup via auth_code_id and must not weaken that contract.
     *
     * @param list<string> $scopes
     */
    public function issueAuthorizationCode(
        PickwareOAuthClientEntity $client,
        string $userId,
        string $redirectUri,
        array $scopes,
        string $codeChallenge,
        string $codeChallengeMethod,
    ): string {
        // phpcs:ignore ShopwarePlugins.Functions.NativeHexBinConversion.NoBin2Hex -- Not a UUID conversion
        $authCodeId = bin2hex(random_bytes(32));
        $expiresAt = new DateTimeImmutable('+10 minutes');

        $createCode = fn() => $this->authCodeRepository->createAuthCode(
            codeIdentifier: $authCodeId,
            clientDalId: $client->getId(),
            userId: $userId,
            scopes: $scopes,
            redirectUri: $redirectUri,
            codeChallenge: $codeChallenge,
            codeChallengeMethod: $codeChallengeMethod,
            expiresAt: $expiresAt,
        );

        if ($client->getRegistrationType() === ClientRegistrationType::ClientIdMetadataDocument) {
            $this->entityManager->runInTransactionWithRetry(function() use ($client, $createCode): void {
                // Serialize issuance with the scheduled refresh that revokes grants for obsolete metadata.
                $hash = $client->getCimdDocumentHash();
                $criteria = [
                    'id' => $client->getId(),
                    'isActive' => true,
                    'cimdDocumentHash' => $hash,
                ];
                if ($hash === null || !$this->entityManager->lockPessimistically(PickwareOAuthClientDefinition::class, $criteria, Context::createDefaultContext())) {
                    throw AuthorizationRequestException::invalidRequest('The app details changed. Restart authorization.');
                }

                $createCode();
            });
        } else {
            $createCode();
        }

        return $this->encrypt(Json::stringify([
            'client_id' => $client->getClientId(),
            'redirect_uri' => $redirectUri,
            'auth_code_id' => $authCodeId,
            'scopes' => $scopes,
            'user_id' => $userId,
            'expire_time' => $expiresAt->getTimestamp(),
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => $codeChallengeMethod,
        ]));
    }

    /**
     * Builds the redirect URL the consent screen sends the user-agent to.
     */
    public function buildRedirectUrl(string $redirectUri, string $encryptedCode, string $state): string
    {
        $redirectUri = new Uri($redirectUri);
        $appendedQuery = Query::build(
            ['code' => $encryptedCode] + ($state === '' ? [] : ['state' => $state]),
        );

        return (string) $redirectUri->withQuery(
            $redirectUri->getQuery() === '' ? $appendedQuery : sprintf('%s&%s', $redirectUri->getQuery(), $appendedQuery),
        );
    }
}
