<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\BundleInstaller;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Adapter\Storage\AbstractKeyValueStorage;
use Shopware\Core\Framework\DataAbstractionLayer\Indexing\EntityIndexerRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Indexing\Subscriber\RegisteredIndexerSubscriber;
use Shopware\Core\Framework\Migration\IndexerQueuer;
use Shopware\Core\Framework\Util\Json;
use Symfony\Component\DependencyInjection\ContainerInterface;

// Shopware drops queued indexers missing from the container; Pickware ones are missing until their plugin is active.
class IndexerDeferral
{
    public const DEFERRED_INDEXERS_STORAGE_KEY = 'PickwareBundleInstaller.deferredIndexers';
    private const PICKWARE_INDEXER_NAME_PREFIX = 'Pickware';

    public function __construct(
        private readonly Connection $connection,
        private readonly IndexerQueuer $indexerQueuer,
        private readonly EntityIndexerRegistry $entityIndexerRegistry,
        private readonly AbstractKeyValueStorage $keyValueStorage,
    ) {}

    public static function createForContainer(ContainerInterface $container): self
    {
        /** @var Connection $connection */
        $connection = $container->get(Connection::class);
        /** @var IndexerQueuer $indexerQueuer */
        $indexerQueuer = $container->get(IndexerQueuer::class);
        /** @var EntityIndexerRegistry $entityIndexerRegistry */
        $entityIndexerRegistry = $container->get(EntityIndexerRegistry::class);
        /** @var AbstractKeyValueStorage $keyValueStorage */
        $keyValueStorage = $container->get(AbstractKeyValueStorage::class);

        return new self($connection, $indexerQueuer, $entityIndexerRegistry, $keyValueStorage);
    }

    public function deferUnavailableQueuedIndexers(): void
    {
        $unavailableIndexers = array_filter(
            $this->indexerQueuer->getIndexers(),
            fn(string $indexerName) => str_starts_with($indexerName, self::PICKWARE_INDEXER_NAME_PREFIX)
                && $this->entityIndexerRegistry->getIndexer($indexerName) === null,
            ARRAY_FILTER_USE_KEY,
        );
        if ($unavailableIndexers !== []) {
            $deferredIndexers = $this->getDeferredIndexers();
            foreach ($unavailableIndexers as $indexerName => $options) {
                $deferredIndexers[] = [
                    'name' => $indexerName,
                    'options' => $options,
                ];
            }
            $this->keyValueStorage->set(self::DEFERRED_INDEXERS_STORAGE_KEY, $deferredIndexers);
            $this->indexerQueuer->finishIndexer(array_keys($unavailableIndexers));
        }

        $this->runQueuedIndexers();
    }

    public function runAvailableDeferredIndexers(): void
    {
        $stillUnavailableIndexers = [];
        foreach ($this->getDeferredIndexers() as $deferredIndexer) {
            if ($this->entityIndexerRegistry->getIndexer($deferredIndexer['name']) === null) {
                $stillUnavailableIndexers[] = $deferredIndexer;

                continue;
            }
            IndexerQueuer::registerIndexer($this->connection, $deferredIndexer['name'], $deferredIndexer['options']);
        }
        if ($stillUnavailableIndexers === []) {
            $this->keyValueStorage->remove(self::DEFERRED_INDEXERS_STORAGE_KEY);
        } else {
            $this->keyValueStorage->set(self::DEFERRED_INDEXERS_STORAGE_KEY, $stillUnavailableIndexers);
        }

        $this->runQueuedIndexers();
    }

    private function runQueuedIndexers(): void
    {
        (new RegisteredIndexerSubscriber($this->indexerQueuer, $this->entityIndexerRegistry))->runRegisteredIndexers();
    }

    /**
     * @return list<array{name: string, options: list<string>}>
     */
    private function getDeferredIndexers(): array
    {
        /** @var list<array{name: string, options: list<string>}> $deferredIndexers */
        $deferredIndexers = Json::decodeToList(
            (string) $this->keyValueStorage->get(self::DEFERRED_INDEXERS_STORAGE_KEY, ''),
        );

        return $deferredIndexers;
    }
}
