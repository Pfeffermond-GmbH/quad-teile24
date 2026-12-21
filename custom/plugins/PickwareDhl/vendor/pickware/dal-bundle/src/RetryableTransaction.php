<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\TransactionRolledBack;
use Pickware\DalBundle\Increment\MessageQueueStatsIncrementDeferral;
use ReflectionProperty;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteException;
use Throwable;

/**
 * Executes a closure inside a DBAL transaction and retries it when the database rolls it back with a retryable error
 * (deadlock, lock-wait timeout or a snapshot isolation conflict).
 *
 * This is the single retry mechanism used across our code. It repairs the connection after the Doctrine DBAL savepoint
 * bug (doctrine/dbal#6651, "SAVEPOINT ... does not exist" after a deadlock in nested transactions) itself, so it does not
 * depend on the Shopware version, and spreads contending transactions out using capped exponential backoff with full
 * jitter instead of a fixed micro-sleep. Full jitter prevents synchronized retries that immediately re-collide
 * (thundering herd) when several transactions are queued on the same rows.
 *
 * Because the closure may run multiple times it MUST be idempotent: it must not cause side effects outside its own
 * transactional scope, except through OutermostTransactionCallbacks::runOnce().
 *
 * When it opens the outermost transaction, the message queue statistics increments of the messages the closure
 * dispatches are written only after the commit, so that concurrent transactions dispatching messages of the same class
 * do not wait for each other's statistics row lock.
 */
class RetryableTransaction
{
    private const DEFAULT_BASE_DELAY_IN_MICROSECONDS = 5_000;
    private const DEFAULT_MAX_DELAY_IN_MICROSECONDS = 250_000;
    private const DEFAULT_MAX_ATTEMPTS = 10;

    // innodb_snapshot_isolation (default from MariaDB 11.6.2), which DBAL reports as a deadlock only from 4.5.1 on (doctrine/dbal#7553)
    private const MARIADB_RECORD_CHANGED_ERROR_CODE = 1020;

    public function __construct(
        private readonly RetrySleeper $sleeper = new RetrySleeper(),
        private readonly int $baseDelayInMicroseconds = self::DEFAULT_BASE_DELAY_IN_MICROSECONDS,
        private readonly int $maxDelayInMicroseconds = self::DEFAULT_MAX_DELAY_IN_MICROSECONDS,
        private readonly int $maxAttempts = self::DEFAULT_MAX_ATTEMPTS,
        private readonly ?MessageQueueStatsIncrementDeferral $messageQueueStatsIncrementDeferral = null,
        private readonly ?OutermostTransactionCallbacks $outermostTransactionCallbacks = null,
    ) {}

    /**
     * Convenience entry point for callers that construct the transaction inline instead of injecting the service.
     * Uses the default backoff configuration.
     *
     * @deprecated Will be removed in 6.0.0. Use EntityManager::runInTransactionWithRetry() if the class already depends on the EntityManager, otherwise inject RetryableTransaction and call run().
     *
     * @template ReturnValue
     *
     * @param Closure():ReturnValue $closure
     *
     * @return ReturnValue
     */
    public static function retryable(Connection $connection, Closure $closure): mixed
    {
        return (new self())->run($connection, $closure);
    }

    /**
     * @template ReturnValue
     *
     * @param Closure():ReturnValue $closure
     *
     * @return ReturnValue
     */
    public function run(Connection $connection, Closure $closure): mixed
    {
        $callbacks = $this->outermostTransactionCallbacks;
        // Follows our outermost run, not the database's, so a run inside a transaction opened elsewhere still runs its side effects once
        if ($callbacks === null || $callbacks->isCollecting()) {
            return $this->runDeferringMessageQueueStatsIncrements($connection, $closure);
        }

        $callbacks->start();
        try {
            $result = $this->runDeferringMessageQueueStatsIncrements($connection, $closure);
        } catch (Throwable $throwable) {
            $callbacks->compensateAfterFinalFailure($throwable);

            throw $throwable;
        }
        $callbacks->reset();

        return $result;
    }

    /**
     * @template ReturnValue
     *
     * @param Closure():ReturnValue $closure
     *
     * @return ReturnValue
     */
    private function runDeferringMessageQueueStatsIncrements(Connection $connection, Closure $closure): mixed
    {
        $deferral = $this->messageQueueStatsIncrementDeferral;
        // Only the outermost commit may flush, so a nested transaction leaves that to an outer one of ours or does not defer at all
        if ($deferral === null || $deferral->isDeferring() || $connection->getTransactionNestingLevel() > 0) {
            return $this->runWithRetries($connection, $closure);
        }

        try {
            $result = $this->runWithRetries($connection, function() use ($deferral, $closure): mixed {
                $deferral->start();

                return $closure();
            });
        } catch (Throwable $throwable) {
            $deferral->discard();

            throw $throwable;
        }
        $deferral->flush();

        return $result;
    }

    /**
     * @template ReturnValue
     *
     * @param Closure():ReturnValue $closure
     *
     * @return ReturnValue
     */
    private function runWithRetries(Connection $connection, Closure $closure): mixed
    {
        $attempt = 0;
        $transactionNestingLevel = $connection->getTransactionNestingLevel();

        while (true) {
            $attempt++;
            try {
                return $connection->transactional($closure);
            } catch (Throwable $throwable) {
                if ($transactionNestingLevel > 0) {
                    // This transaction was nested in another one. The database already rolled back the whole (outermost)
                    // transaction, so only the outermost RetryableTransaction may retry. Rethrow to let it do so.
                    throw $throwable;
                }

                $this->resetNestingLevelLeftBehindByFailedSavepointRollback($connection);

                if ($attempt >= $this->maxAttempts || !self::isRetryable($throwable)) {
                    throw $throwable;
                }

                $this->sleeper->sleepMicroseconds($this->calculateDelayInMicroseconds($attempt));
            }
        }
    }

    // Copy of the repair in Shopware's RetryableTransaction::transactional(), which only exists from Shopware 6.7.9.0 on
    private function resetNestingLevelLeftBehindByFailedSavepointRollback(Connection $connection): void
    {
        if ($connection->getTransactionNestingLevel() === 0) {
            return;
        }

        // doctrine/dbal#6651: a failing ROLLBACK TO SAVEPOINT never decrements the level, so the next begin would only set a savepoint in autocommit mode
        (new ReflectionProperty(Connection::class, 'transactionNestingLevel'))->setValue($connection, 0);
        // Not rollBack(): PDO throws when the database already ended the transaction, a raw ROLLBACK is a no-op then
        $connection->executeStatement('ROLLBACK');
    }

    /**
     * Only transient database failures are worth retrying. A deadlock can also surface as a missing savepoint while
     * unwinding nested transactions (doctrine/dbal#6651), which DBAL reports as a plain DriverException. Anything else
     * (e.g. a domain exception thrown to roll the transaction back) is deterministic and must not be retried, unless it
     * declares itself as a conflict with a concurrent transaction via ResolvableByTransactionRetry.
     *
     * Shopware's DAL does not let the raw DBAL exception bubble up: it collects write failures in a WriteException whose
     * causes live in a private array reachable only via getExceptions(), not via the standard $previous chain. A
     * deadlock during a DAL write therefore arrives wrapped in a WriteException and must be unwrapped to be recognized
     * as transient. We also follow $previous so a deadlock nested in any wrapping exception is still detected.
     *
     * A WriteException is only retried when *every* collected write failure is itself retryable. If even one is a
     * deterministic error (e.g. a constraint violation), retrying cannot make it succeed, so we fail fast instead of
     * burning the whole retry budget on an error that will recur on every attempt.
     */
    public static function isRetryable(Throwable $throwable): bool
    {
        if (
            $throwable instanceof RetryableException
            || $throwable instanceof TransactionRolledBack
            || $throwable instanceof ResolvableByTransactionRetry
        ) {
            return true;
        }

        if (
            $throwable instanceof DriverException
            && preg_match('/SAVEPOINT [^\\s]+ does not exist/', $throwable->getMessage()) === 1
        ) {
            return true;
        }

        if ($throwable instanceof DriverException && $throwable->getCode() === self::MARIADB_RECORD_CHANGED_ERROR_CODE) {
            return true;
        }

        if ($throwable instanceof WriteException) {
            $innerExceptions = $throwable->getExceptions();
            if ($innerExceptions !== []) {
                foreach ($innerExceptions as $innerException) {
                    if (!self::isRetryable($innerException)) {
                        return false;
                    }
                }

                return true;
            }
        }

        if ($throwable->getPrevious() !== null) {
            return self::isRetryable($throwable->getPrevious());
        }

        return false;
    }

    /**
     * Capped exponential backoff with full jitter.
     *
     * The window doubles per attempt (base, 2*base, 4*base, …) up to a cap, and the actual delay is drawn uniformly
     * from [0, window]. Full jitter is what desynchronizes a group of transactions queued on the same row, so they no
     * longer wake up and re-collide in lockstep.
     */
    private function calculateDelayInMicroseconds(int $attempt): int
    {
        $exponent = min($attempt - 1, 30);
        $window = min($this->maxDelayInMicroseconds, $this->baseDelayInMicroseconds * (2 ** $exponent));

        return random_int(0, $window);
    }
}
