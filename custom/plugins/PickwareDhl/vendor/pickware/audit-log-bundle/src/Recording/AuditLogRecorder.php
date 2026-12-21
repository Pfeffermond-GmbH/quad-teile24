<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Recording;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use Pickware\AuditLogBundle\Attribution\Attribution;
use Pickware\AuditLogBundle\Attribution\AttributionResolver;
use Pickware\AuditLogBundle\Attribution\AttributionSnapshotGenerator;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PostWriteValidationEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\ResetInterface;

class AuditLogRecorder implements ResetInterface
{
    /** @var (Closure(PostWriteValidationEvent): void)|null */
    private ?Closure $entityChangeListener = null;

    public function __construct(
        private readonly AuditLogWriter $auditLogWriter,
        private readonly AuditLogEntityChangeCollector $auditLogEntityChangeCollector,
        private readonly AttributionResolver $attributionResolver,
        private readonly AttributionSnapshotGenerator $attributionSnapshotGenerator,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * Records the entity writes of the callback under one entry. The entry is only created by the first write, so an
     * activity that writes nothing, such as a failed or denied one, leaves no trace.
     *
     * @template ReturnValue
     * @param Closure(): ReturnValue $callback
     * @return ReturnValue
     */
    public function runInScope(AuditLogScope $scope, Context $context, Closure $callback): mixed
    {
        if ($this->entityChangeListener !== null) {
            throw new LogicException('An audit log scope is already running.');
        }

        $entryId = Uuid::randomHex();
        $startedAt = $this->now();
        $entry = null;
        $buildEntry = function() use (&$entry, $scope, $context, $startedAt): AuditLogEntryDraft {
            return $entry ??= $this->buildEntry($scope, $context, $startedAt);
        };
        // Listening only while a scope runs keeps the listener out of every other write, such as the update of the
        // plugin entity during a plugin update, when the container may still hold the previous release's services.
        // It is not a validator: running inside the write transaction makes a failing audit write roll the business
        // write back.
        $this->entityChangeListener = function(PostWriteValidationEvent $event) use ($entryId, $buildEntry): void {
            $entityChanges = $this->auditLogEntityChangeCollector->collectEntityChanges($event);
            if ($entityChanges === []) {
                return;
            }
            $this->auditLogWriter->ensureEntryExists($entryId, $buildEntry, $this->now());
            $this->auditLogWriter->insertEntityChanges($entryId, $entityChanges, $this->now());
        };
        $this->eventDispatcher->addListener(PostWriteValidationEvent::class, $this->entityChangeListener);

        try {
            return $callback();
        } finally {
            $this->reset();
            if ($entry !== null) {
                $this->auditLogWriter->finishEntry($entryId, $this->now());
            }
        }
    }

    public function reset(): void
    {
        if ($this->entityChangeListener === null) {
            return;
        }
        $this->eventDispatcher->removeListener(PostWriteValidationEvent::class, $this->entityChangeListener);
        $this->entityChangeListener = null;
    }

    private function buildEntry(AuditLogScope $scope, Context $context, string $startedAt): AuditLogEntryDraft
    {
        $attribution = $this->attributionResolver->findAttribution($context);
        if (!$attribution instanceof Attribution) {
            throw new LogicException('An audited activity must carry an attribution.');
        }
        $actor = $attribution->getActor();
        $via = $attribution->getVia();

        return new AuditLogEntryDraft(
            scope: $scope,
            actor: $actor,
            actorSnapshot: $this->attributionSnapshotGenerator->createSnapshot($actor->getType(), $actor->getId(), $context),
            via: $via,
            viaSnapshot: $via === null ? null : $this->attributionSnapshotGenerator->createSnapshot($via->getType(), $via->getId(), $context),
            startedAt: $startedAt,
        );
    }

    private function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(Defaults::STORAGE_DATE_TIME_FORMAT);
    }
}
