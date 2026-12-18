<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Shopware\Core\Framework\Api\Sync\SyncBehavior;
use Shopware\Core\Framework\Api\Sync\SyncOperation;
use Shopware\Core\Framework\Api\Sync\SyncResult;
use Shopware\Core\Framework\Api\Sync\SyncService;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenContainerEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Facade\RepositoryWriterFacade;
use Shopware\Core\Framework\Log\Package;

/**
 * The `writer` script service with a fresh app context for every call.
 *
 * @internal
 */
#[Package('framework')]
class ContextIsolatingRepositoryWriterFacade extends RepositoryWriterFacade
{
    public function __construct(
        private readonly DefinitionInstanceRegistry $registry,
        private readonly SyncService $syncService,
        private readonly AppContextFactory $contextFactory
    ) {
        parent::__construct($registry, $syncService, $contextFactory->create());
    }

    /**
     * @param array<int, array<string, mixed>> $payload
     */
    public function upsert(string $entityName, array $payload): EntityWrittenContainerEvent
    {
        return $this->registry->getRepository($entityName)->upsert($payload, $this->contextFactory->create());
    }

    /**
     * @param array<int, array<string, mixed>> $payload
     */
    public function delete(string $entityName, array $payload): EntityWrittenContainerEvent
    {
        return $this->registry->getRepository($entityName)->delete($payload, $this->contextFactory->create());
    }

    /**
     * @param array<int|string, array{entity: string, action: string, payload: array<int, array<string, mixed>>, key?: string}> $payload
     */
    public function sync(array $payload): SyncResult
    {
        $operations = [];
        foreach ($payload as $key => $operation) {
            if (isset($operation['key'])) {
                $key = $operation['key'];
            }
            $operations[] = new SyncOperation((string) $key, (string) $operation['entity'], (string) $operation['action'], $operation['payload']);
        }

        return $this->syncService->sync($operations, $this->contextFactory->create(), new SyncBehavior());
    }
}
