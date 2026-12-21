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
use LogicException;
use Symfony\Contracts\Service\ResetInterface;
use Throwable;

// Runs side effects once per outermost RetryableTransaction, even when it retries, and compensates them when it finally fails.
class OutermostTransactionCallbacks implements ResetInterface
{
    private bool $isCollecting = false;

    /** @var array<string, array{inputFingerprint: string, result: mixed, compensate: ?Closure(mixed): void}> */
    private array $sideEffectsByKey = [];

    public function isCollecting(): bool
    {
        return $this->isCollecting;
    }

    /**
     * $key names the side effect, $inputFingerprint the inputs it runs with, which a retry can read differently once the
     * transaction that won the deadlock committed. The same key with another fingerprint fails the attempt without a retry.
     * $compensate undoes an effect that completed, once the outermost transaction finally fails. An effect that throws
     * is neither memoized nor compensated and runs again on the next attempt, so it must undo its own partial work
     * before throwing.
     *
     * @template Result
     *
     * @param Closure(): Result $effect
     * @param null|Closure(Result): void $compensate
     *
     * @return Result
     */
    public function runOnce(string $key, string $inputFingerprint, Closure $effect, ?Closure $compensate): mixed
    {
        if (!$this->isCollecting) {
            throw new LogicException('A side effect can only run once per transaction inside an outermost retryable transaction.');
        }
        $sideEffect = $this->sideEffectsByKey[$key] ?? null;
        if ($sideEffect !== null) {
            if ($sideEffect['inputFingerprint'] !== $inputFingerprint) {
                throw SideEffectInputsChangedException::betweenAttempts($key);
            }

            return $sideEffect['result'];
        }

        $result = $effect();
        $this->sideEffectsByKey[$key] = [
            'inputFingerprint' => $inputFingerprint,
            'result' => $result,
            'compensate' => $compensate,
        ];

        return $result;
    }

    public function start(): void
    {
        $this->reset();
        $this->isCollecting = true;
    }

    public function compensateAfterFinalFailure(Throwable $failure): void
    {
        $sideEffects = $this->sideEffectsByKey;
        $this->reset();
        $compensationFailuresByKey = [];
        foreach ($sideEffects as $key => $sideEffect) {
            if ($sideEffect['compensate'] === null) {
                continue;
            }
            try {
                $sideEffect['compensate']($sideEffect['result']);
            } catch (Throwable $compensationFailure) {
                $compensationFailuresByKey[$key] = $compensationFailure;
            }
        }
        if ($compensationFailuresByKey !== []) {
            throw SideEffectCompensationFailedException::afterFinalFailure($compensationFailuresByKey, $failure);
        }
    }

    public function reset(): void
    {
        $this->isCollecting = false;
        $this->sideEffectsByKey = [];
    }
}
