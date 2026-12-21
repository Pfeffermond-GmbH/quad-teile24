<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DebugBundle\Telemetry;

interface TelemetryServiceInterface
{
    /**
     * Record a telemetry measurement.
     *
     * @param string $version A free-form version identifier for the schema of `$value`. Bumping
     *                        this lets the consumer evolve the value shape without losing the
     *                        ability to interpret older records.
     * @param string $type    Event identifier in `<lower-kebab-prefix>.<event-name>` form, where
     *                        the prefix is the bundle or plugin emitting the event (e.g.
     *                        `pickware-erp.order-imported`, `pickware-debug.telemetry-buffer-overflow`).
     *                        The prefix prevents collisions between bundles and makes the data
     *                        partitionable downstream.
     * @param mixed  $value   Arbitrary JSON-serializable payload for the event. Implementations
     *                        may truncate oversized values; callers should keep them small.
     */
    public function record(string $version, string $type, mixed $value): void;
}
