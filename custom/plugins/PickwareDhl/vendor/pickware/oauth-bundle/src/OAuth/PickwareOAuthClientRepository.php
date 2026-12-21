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

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\Traits\ClientTrait;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdClientResolver;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdClientSynchronizer;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdConfiguration;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdException;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class PickwareOAuthClientRepository implements ClientRepositoryInterface
{
    /**
     * @param EntityRepository<EntityCollection<Entity>> $clientRepository
     */
    public function __construct(
        #[Autowire(service: PickwareOAuthClientDefinition::ENTITY_NAME . '.repository')]
        private readonly EntityRepository $clientRepository,
        private readonly CimdClientResolver $cimdClientResolver,
        private readonly CimdClientSynchronizer $cimdClientSynchronizer,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @param string $clientIdentifier
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function getClientEntity($clientIdentifier): ?ClientEntityInterface
    {
        $client = $this->loadExistingClient($clientIdentifier);

        if (!$client || !$client->getIsActive() || $client->getClientId() === '') {
            return null;
        }

        if ($client->getRegistrationType() === ClientRegistrationType::ClientIdMetadataDocument) {
            $lastFetch = $client->getCimdLastFetchedAt();
            if (
                $client->getCimdDocumentHash() === null || $lastFetch === null
                || $lastFetch->getTimestamp() <= time() - CimdConfiguration::MAX_CACHE_TTL_SECONDS
            ) {
                return null;
            }
        }

        $leagueClient = new class implements ClientEntityInterface {
            use ClientTrait;
            use EntityTrait;

            /**
             * @param non-empty-string $identifier
             * @param list<string> $redirectUri
             */
            public function configure(
                string $identifier,
                string $name,
                array $redirectUri,
                bool $isConfidential,
            ): void {
                $this->identifier = $identifier;
                $this->name = $name;
                $this->redirectUri = $redirectUri;
                $this->isConfidential = $isConfidential;
            }
        };

        $leagueClient->configure(
            $client->getClientId(),
            $client->getName(),
            $client->getRedirectUris(),
            $client->isConfidential(),
        );

        return $leagueClient;
    }

    /**
     * @param string $clientIdentifier
     * @param string|null $clientSecret
     * @param string|null $grantType
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        if (!in_array($grantType, OAuthConfiguration::GRANT_TYPES_SUPPORTED, true)) {
            return false;
        }

        $client = $this->loadExistingClient($clientIdentifier);

        // Always run exactly one password_verify regardless of branch. Without this, the
        // unknown-client / inactive-client paths would return measurably faster than the
        // confidential / wrong-secret paths, leaking which `client_id`s exist via timing.
        // RFC 6819 §4.4.1.4 calls this out as a real attack on confidential client auth.
        // The dummy hash is computed once per process (`static`) and is a real bcrypt hash so
        // `password_verify` does the same amount of work it would on a real `client_secret_hash`.
        static $dummyBcryptHash = null;
        $dummyBcryptHash ??= password_hash('', PASSWORD_DEFAULT);

        $secretHash = $client?->getClientSecretHash() ?? $dummyBcryptHash;
        $isSecretValid = password_verify($clientSecret ?? '', $secretHash);

        if (!$client || !$client->getIsActive()) {
            return false;
        }

        if ($client->hasSharedSecret()) {
            return $clientSecret !== null && $isSecretValid;
        }

        if (!$client->usesNoClientAuthentication()) {
            return false;
        }

        // Public clients MUST NOT use client authentication per RFC 6749 §3.2.1. If a public
        // client attempts to send a `client_secret` anyway, reject it: that's a misconfigured
        // (or hostile) caller and tolerating it would mask bugs and weaken the contract.
        return $clientSecret === null;
    }

    public function loadClient(string $clientIdentifier): ?PickwareOAuthClientEntity
    {
        if ($this->cimdClientResolver->isCimdClientId($clientIdentifier)) {
            return $this->loadCimdClient($clientIdentifier, false);
        }

        return $this->loadExistingClient($clientIdentifier);
    }

    public function loadExistingClient(string $clientIdentifier): ?PickwareOAuthClientEntity
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('clientId', $clientIdentifier));

        /** @var PickwareOAuthClientEntity|null $client */
        $client = $this->clientRepository
            ->search($criteria, Context::createDefaultContext())
            ->first();

        return $client?->getClientId() === $clientIdentifier ? $client : null;
    }

    public function refreshCimdClient(string $clientIdentifier): ?PickwareOAuthClientEntity
    {
        if (!$this->cimdClientResolver->isCimdClientId($clientIdentifier)) {
            return null;
        }

        return $this->loadCimdClient($clientIdentifier, true);
    }

    private function loadCimdClient(string $url, bool $refresh): ?PickwareOAuthClientEntity
    {
        try {
            $document = $refresh ? $this->cimdClientResolver->refresh($url) : $this->cimdClientResolver->resolve($url);

            return $this->cimdClientSynchronizer->synchronize($document, Context::createDefaultContext());
        } catch (CimdException $exception) {
            $this->logger->info(
                'Refused to resolve CIMD client',
                [
                    'cimd_url' => $url,
                    'cimd_kind' => $exception->kind,
                    'cimd_message' => $exception->getMessage(),
                ],
            );

            return null;
        }
    }
}
