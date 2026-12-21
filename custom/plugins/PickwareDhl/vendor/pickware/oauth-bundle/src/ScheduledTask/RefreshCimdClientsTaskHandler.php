<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\ScheduledTask;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdClientSynchronizer;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdException;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdMetadataCache;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdMetadataDocument;
use Pickware\OAuthBundle\ClientIdMetadataDocument\CimdMetadataFetcher;
use Pickware\OAuthBundle\FeatureFlag\PickwareOAuthProdFeatureFlag;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskCollection;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

#[AsMessageHandler(handles: RefreshCimdClientsTask::class)]
class RefreshCimdClientsTaskHandler extends ScheduledTaskHandler
{
    private const SCAN_LIMIT = 100;
    private const REFRESH_LIMIT = 5;
    private const REQUIRE_CONFIRMATION = [
        CimdException::KIND_INVALID_DOCUMENT,
        CimdException::KIND_UNTRUSTED_URL,
    ];

    /**
     * @param EntityRepository<ScheduledTaskCollection> $scheduledTaskRepository
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly CimdMetadataFetcher $fetcher,
        private readonly CimdMetadataCache $metadataCache,
        private readonly CimdClientSynchronizer $synchronizer,
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
        private readonly FeatureFlagService $featureFlagService,
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public function run(): void
    {
        $this->refreshBatch(new RefreshCimdClientsBatchMessage(afterClientId: ''));
    }

    #[AsMessageHandler]
    public function refreshBatch(RefreshCimdClientsBatchMessage $message): void
    {
        if (!$this->featureFlagService->isActive(PickwareOAuthProdFeatureFlag::NAME)) {
            return;
        }

        $clients = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT LOWER(HEX(c.`id`)) AS id, c.`client_id`, c.`cimd_last_fetched_at`, c.`cimd_document_hash`
                FROM `pickware_oauth_client` c
                WHERE c.`id` > UNHEX(:lastId)
                  AND c.`registration_type` = :type AND c.`is_active` = 1
                  AND EXISTS (
                      SELECT 1 FROM `pickware_oauth_refresh_token` rt
                      WHERE rt.`pickware_oauth_client_id` = c.`id`
                        AND rt.`revoked_at` IS NULL AND rt.`expires_at` > UTC_TIMESTAMP(3)
                  )
                ORDER BY c.`id`
                LIMIT :batchSize
                SQL,
            [
                'lastId' => $message->afterClientId,
                'type' => ClientRegistrationType::ClientIdMetadataDocument->value,
                'batchSize' => self::SCAN_LIMIT,
            ],
            ['batchSize' => ParameterType::INTEGER],
        );

        $context = Context::createDefaultContext();
        $attempts = 0;
        foreach ($clients as $index => $client) {
            if ($attempts === self::REFRESH_LIMIT) {
                $this->messageBus->dispatch(new RefreshCimdClientsBatchMessage($clients[$index - 1]['id']));

                return;
            }

            try {
                $cached = $this->metadataCache->get($client['client_id']);
                if ($cached !== null && $cached->bodyHash === $client['cimd_document_hash']) {
                    continue;
                }

                ++$attempts;
                $this->refreshClient($client['id'], $client['client_id'], $client['cimd_last_fetched_at'], $context);
            } catch (Throwable $exception) {
                $this->exceptionLogger->error('CIMD client refresh failed.', [
                    'clientId' => $client['id'],
                    'exceptionClass' => $exception::class,
                ]);
            }
        }

        if (count($clients) === self::SCAN_LIMIT) {
            $this->messageBus->dispatch(new RefreshCimdClientsBatchMessage($clients[array_key_last($clients)]['id']));
        }
    }

    private function refreshClient(string $id, string $url, ?string $lastFetchedAt, Context $context): void
    {
        try {
            $document = $this->refreshMetadata($url);
        } catch (CimdException $exception) {
            $revoke = in_array($exception->httpStatus, [404, 410], true)
                || in_array($exception->kind, self::REQUIRE_CONFIRMATION, true);
            $this->exceptionLogger->error(
                $revoke ? 'CIMD client revocation requested.' : 'CIMD client refresh skipped.',
                [
                    'clientId' => $id,
                    'kind' => $exception->kind,
                    'httpStatus' => $exception->httpStatus,
                ],
            );
            if (!$revoke) {
                return;
            }
            $document = null;
        }

        $this->synchronizer->synchronizeExisting($id, $lastFetchedAt, $document, $context);
    }

    private function refreshMetadata(string $url): CimdMetadataDocument
    {
        try {
            return $this->fetcher->fetch($url);
        } catch (CimdException $exception) {
            if (!in_array($exception->kind, self::REQUIRE_CONFIRMATION, true)) {
                throw $exception;
            }

            return $this->fetcher->fetch($url);
        }
    }
}
