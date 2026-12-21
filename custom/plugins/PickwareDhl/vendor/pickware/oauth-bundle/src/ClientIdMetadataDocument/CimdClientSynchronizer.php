<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\ClientIdMetadataDocument;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Pickware\DalBundle\EntityManager;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Pickware\OAuthBundle\OAuth\OAuthGrantRevoker;
use Pickware\OAuthBundle\OAuth\PrivateKeyJwt\JwksCache;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Lazily synchronizes a `pickware_oauth_client` row for a CIMD URL the first time it is used
 * in an authorization flow. Reuses the existing FK relationships from authorization codes and
 * refresh tokens, keeping the rest of the authorization-server pipeline unchanged.
 *
 * Subsequent resolves update the row only when the document hash changed, so the operator-facing
 * client list reflects the current metadata without writing on every request.
 */
class CimdClientSynchronizer
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly Connection $connection,
        private readonly JwksCache $jwksCache,
        private readonly OAuthGrantRevoker $grantRevoker,
        private readonly CimdMetadataCache $metadataCache,
    ) {}

    public function synchronize(CimdMetadataDocument $document, Context $context): PickwareOAuthClientEntity
    {
        return $this->entityManager->runInTransactionWithRetry(function() use ($document, $context): PickwareOAuthClientEntity {
            $row = $this->connection->fetchAssociative(
                <<<'SQL'
                    SELECT LOWER(HEX(`id`)) AS id, `client_id`, `cimd_last_fetched_at`, `cimd_document_hash`
                    FROM `pickware_oauth_client` WHERE `client_id` = :url FOR UPDATE
                    SQL,
                ['url' => $document->url],
            );
            // The unique index compares URLs case-insensitively, but their paths can identify different apps.
            if ($row !== false && $row['client_id'] !== $document->url) {
                throw CimdException::invalidDocument('The document URL conflicts with another registered identifier.');
            }
            if ($document->isFromCache() && $this->metadataCache->get($document->url)?->bodyHash !== $document->bodyHash) {
                throw CimdException::fetchFailed('The CIMD document expired or changed during authorization.');
            }
            if ($document->isFromCache() || ($row['cimd_last_fetched_at'] ?? null) !== $document->getPreviousFetch()) {
                if ($row === false || $row['cimd_document_hash'] !== $document->bodyHash) {
                    $this->metadataCache->delete($document->url);

                    throw CimdException::fetchFailed('The CIMD document no longer matches the client.');
                }

                return $this->entityManager->getByPrimaryKey(PickwareOAuthClientDefinition::class, $row['id'], $context);
            }

            $existing = $row === false ? null : $this->entityManager->getByPrimaryKey(PickwareOAuthClientDefinition::class, $row['id'], $context);
            $client = $this->upsertIfStale($existing, $document, $context);
            $this->metadataCache->set($document->url, $document);

            return $client;
        });
    }

    public function synchronizeExisting(
        string $clientId,
        ?string $lastFetchedAt,
        ?CimdMetadataDocument $document,
        Context $context,
    ): void {
        $this->entityManager->runInTransactionWithRetry(function() use ($clientId, $lastFetchedAt, $document, $context): void {
            // The network request must not hold a lock or overwrite a newer authorization-time sync.
            $url = $this->connection->fetchOne(
                <<<'SQL'
                    SELECT `client_id` FROM `pickware_oauth_client`
                    WHERE `id` = UNHEX(:id) AND `registration_type` = :type AND `is_active` = 1
                      AND `cimd_last_fetched_at` <=> :lastFetchedAt
                    FOR UPDATE
                    SQL,
                [
                    'id' => $clientId,
                    'type' => ClientRegistrationType::ClientIdMetadataDocument->value,
                    'lastFetchedAt' => $lastFetchedAt,
                ],
            );
            if ($url === false || ($document !== null && $url !== $document->url)) {
                return;
            }

            $existing = $this->entityManager->getByPrimaryKey(PickwareOAuthClientDefinition::class, $clientId, $context);
            if ($document === null) {
                $this->entityManager->update(PickwareOAuthClientDefinition::class, [
                    [
                        'id' => $clientId,
                        'cimdDocumentHash' => null,
                        'cimdLastFetchedAt' => $this->nextFetchTime($existing),
                    ],
                ], $context);
                $this->grantRevoker->revokeForClient($clientId);
                $this->metadataCache->delete($url);

                return;
            }

            $this->upsertIfStale($existing, $document, $context);
            $this->metadataCache->set($url, $document);
        });
    }

    private function nextFetchTime(PickwareOAuthClientEntity $client): DateTimeImmutable
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $previous = $client->getCimdLastFetchedAt();

        // The DATETIME(3) value also serves as the revision for in-flight fetches.
        return $previous === null ? $now : max($now, DateTimeImmutable::createFromInterface($previous)->modify('+1 millisecond'));
    }

    private function insert(CimdMetadataDocument $document, Context $context): PickwareOAuthClientEntity
    {
        $id = Uuid::randomHex();
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(Defaults::STORAGE_DATE_TIME_FORMAT);

        $this->entityManager->create(
            PickwareOAuthClientDefinition::class,
            [
                [
                    'id' => $id,
                    'name' => $document->metadata->clientName,
                    'clientId' => $document->url,
                    // CIMD has no shared-secret channel; private_key_jwt clients authenticate via their JWKS.
                    'clientSecretHash' => null,
                    'redirectUris' => $document->metadata->redirectUris,
                    'allowedScopes' => $document->metadata->allowedScopes,
                    'isActive' => true,
                    'tokenEndpointAuthMethod' => $document->metadata->tokenEndpointAuthMethod,
                    'jwksUri' => $document->metadata->jwksUri,
                    'tokenEndpointAuthSigningAlg' => $document->metadata->tokenEndpointAuthSigningAlg,
                    'registrationType' => ClientRegistrationType::ClientIdMetadataDocument,
                    'cimdDocumentHash' => $document->bodyHash,
                    'cimdLastFetchedAt' => $now,
                    'softwareId' => $document->metadata->softwareId,
                    'softwareVersion' => $document->metadata->softwareVersion,
                    'logoUri' => $document->metadata->logoUri,
                    'clientUri' => $document->metadata->clientUri,
                    'tosUri' => $document->metadata->tosUri,
                    'policyUri' => $document->metadata->policyUri,
                    'contacts' => $document->metadata->contacts,
                ],
            ],
            $context,
        );

        /** @var PickwareOAuthClientEntity $entity */
        $entity = $this->entityManager->findByPrimaryKey(
            PickwareOAuthClientDefinition::class,
            $id,
            $context,
        );

        return $entity;
    }

    private function upsertIfStale(
        ?PickwareOAuthClientEntity $existing,
        CimdMetadataDocument $document,
        Context $context,
    ): PickwareOAuthClientEntity {
        if ($existing === null) {
            try {
                return $this->insert($document, $context);
            } catch (UniqueConstraintViolationException $exception) {
                throw CimdException::fetchFailed('The CIMD client was registered during authorization.', $exception);
            }
        }

        $fetchedAt = $this->nextFetchTime($existing);

        if ($existing->getCimdDocumentHash() === $document->bodyHash) {
            // No material change; refresh only the bookkeeping timestamp so cleanup tasks can
            // see the row is "alive" without having to scan the cache.
            $this->entityManager->update(
                PickwareOAuthClientDefinition::class,
                [
                    [
                        'id' => $existing->getId(),
                        'cimdLastFetchedAt' => $fetchedAt,
                    ],
                ],
                $context,
            );

            return $existing;
        }

        if ($this->securityRelevantMetadataChanged($existing, $document)) {
            $this->grantRevoker->revokeForClient($existing->getId());
        }

        $this->entityManager->update(
            PickwareOAuthClientDefinition::class,
            [
                [
                    'id' => $existing->getId(),
                    'name' => $document->metadata->clientName,
                    'redirectUris' => $document->metadata->redirectUris,
                    'allowedScopes' => $document->metadata->allowedScopes,
                    'tokenEndpointAuthMethod' => $document->metadata->tokenEndpointAuthMethod,
                    'jwksUri' => $document->metadata->jwksUri,
                    'tokenEndpointAuthSigningAlg' => $document->metadata->tokenEndpointAuthSigningAlg,
                    'cimdDocumentHash' => $document->bodyHash,
                    'cimdLastFetchedAt' => $fetchedAt,
                    'softwareId' => $document->metadata->softwareId,
                    'softwareVersion' => $document->metadata->softwareVersion,
                    'logoUri' => $document->metadata->logoUri,
                    'clientUri' => $document->metadata->clientUri,
                    'tosUri' => $document->metadata->tosUri,
                    'policyUri' => $document->metadata->policyUri,
                    'contacts' => $document->metadata->contacts,
                ],
            ],
            $context,
        );

        if ($existing->getJwksUri() !== null) {
            $this->jwksCache->delete($existing->getJwksUri());
        }
        if ($document->metadata->jwksUri !== null) {
            $this->jwksCache->delete($document->metadata->jwksUri);
        }

        /** @var PickwareOAuthClientEntity $refreshed */
        $refreshed = $this->entityManager->findByPrimaryKey(
            PickwareOAuthClientDefinition::class,
            $existing->getId(),
            $context,
        );

        return $refreshed;
    }

    private function securityRelevantMetadataChanged(
        PickwareOAuthClientEntity $existing,
        CimdMetadataDocument $document,
    ): bool {
        return $existing->getTokenEndpointAuthMethod() !== $document->metadata->tokenEndpointAuthMethod
            || $existing->getJwksUri() !== $document->metadata->jwksUri
            || $existing->getTokenEndpointAuthSigningAlg() !== $document->metadata->tokenEndpointAuthSigningAlg
            || $existing->getRedirectUris() !== $document->metadata->redirectUris
            || $this->allowedScopesNarrowed($existing->getAllowedScopes(), $document->metadata->allowedScopes);
    }

    /**
     * @param list<string> $previousAllowedScopes
     * @param list<string> $newAllowedScopes
     */
    private function allowedScopesNarrowed(array $previousAllowedScopes, array $newAllowedScopes): bool
    {
        return array_diff($previousAllowedScopes, $newAllowedScopes) !== [];
    }
}
