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

use Shopware\Core\Framework\Increment\AbstractIncrementer;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DeferringIncrementer extends AbstractIncrementer
{
    /**
     * @var list<array{cluster: string, key: string}>
     */
    private array $deferredIncrements = [];

    public function __construct(
        private readonly AbstractIncrementer $decoratedIncrementer,
    ) {}

    public function increment(string $cluster, string $key): void
    {
        $this->deferredIncrements[] = [
            'cluster' => $cluster,
            'key' => $key,
        ];
    }

    public function flush(): void
    {
        foreach ($this->deferredIncrements as $deferredIncrement) {
            $this->decoratedIncrementer->increment($deferredIncrement['cluster'], $deferredIncrement['key']);
        }
    }

    public function decrement(string $cluster, string $key): void
    {
        $this->decoratedIncrementer->decrement($cluster, $key);
    }

    public function list(string $cluster, int $limit = 5, int $offset = 0): array
    {
        return $this->decoratedIncrementer->list($cluster, $limit, $offset);
    }

    public function reset(string $cluster, ?string $key = null): void
    {
        $this->decoratedIncrementer->reset($cluster, $key);
    }

    public function delete(string $cluster, array $keys = []): void
    {
        $this->decoratedIncrementer->delete($cluster, $keys);
    }

    public function getPool(): string
    {
        return $this->decoratedIncrementer->getPool();
    }

    public function getConfig(): array
    {
        return $this->decoratedIncrementer->getConfig();
    }
}
