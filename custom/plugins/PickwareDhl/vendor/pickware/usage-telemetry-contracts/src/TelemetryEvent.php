<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\UsageTelemetryContracts;

use InvalidArgumentException;

final readonly class TelemetryEvent
{
    /**
     * @param array<string, string> $dimensions
     * @param array<string, int> $measures
     */
    public function __construct(
        private string $name,
        private int $schemaVersion,
        private array $dimensions,
        private array $measures,
    ) {
        // Reporters merge dimensions and measures into one property map, so a shared name would overwrite a value.
        $collisions = array_intersect_key($dimensions, $measures);
        if ($collisions !== []) {
            throw new InvalidArgumentException(sprintf(
                'Dimension and measure names of telemetry event \'%s\' collide: \'%s\'',
                $name,
                implode('\', \'', array_keys($collisions)),
            ));
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSchemaVersion(): int
    {
        return $this->schemaVersion;
    }

    /**
     * @return array<string, string>
     */
    public function getDimensions(): array
    {
        return $this->dimensions;
    }

    /**
     * @return array<string, int>
     */
    public function getMeasures(): array
    {
        return $this->measures;
    }
}
