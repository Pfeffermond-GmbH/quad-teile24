<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle\Increment;

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Increment\AbstractIncrementer;
use Shopware\Core\Framework\Increment\IncrementGatewayRegistry;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Contracts\Service\ResetInterface;
use Throwable;

// Shopware counts every dispatched message in one row per message class, which a transaction keeps locked until its commit.
// @phpstan-ignore class.extendsFinalByPhpDoc
#[AsDecorator(decorates: 'shopware.increment.gateway.registry')]
class MessageQueueStatsIncrementDeferral extends IncrementGatewayRegistry implements ResetInterface
{
    private ?DeferringIncrementer $deferringIncrementer = null;

    public function __construct(
        #[AutowireDecorated]
        private readonly IncrementGatewayRegistry $decoratedIncrementGatewayRegistry,
        private readonly LoggerInterface $logger,
    ) {}

    public function get(string $pool): AbstractIncrementer
    {
        if ($pool === self::MESSAGE_QUEUE_POOL && $this->deferringIncrementer !== null) {
            return $this->deferringIncrementer;
        }

        return $this->decoratedIncrementGatewayRegistry->get($pool);
    }

    /**
     * Starts deferring, or starts over when already deferring, which drops the increments of a rolled back attempt.
     */
    public function start(): void
    {
        $this->deferringIncrementer = new DeferringIncrementer(
            $this->decoratedIncrementGatewayRegistry->get(self::MESSAGE_QUEUE_POOL),
        );
    }

    /**
     * Applies the deferred increments, once the transaction they were counted in committed.
     */
    public function flush(): void
    {
        $deferringIncrementer = $this->deferringIncrementer;
        $this->deferringIncrementer = null;
        try {
            $deferringIncrementer?->flush();
        } catch (Throwable $throwable) {
            // The transaction already committed, so a statistics counter must not fail it
            $this->logger->error('Failed to apply the deferred message queue statistics increments', ['exception' => $throwable]);
        }
    }

    public function isDeferring(): bool
    {
        return $this->deferringIncrementer !== null;
    }

    public function discard(): void
    {
        $this->deferringIncrementer = null;
    }

    public function reset(): void
    {
        $this->discard();
    }
}
