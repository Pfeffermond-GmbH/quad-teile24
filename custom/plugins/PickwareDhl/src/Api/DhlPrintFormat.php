<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Api;

enum DhlPrintFormat: string
{
    case A4 = 'A4';
    case LaserA5Sheet105x208 = '910-300-700';
    case LaserA5Sheet105x148 = '910-300-300';
    case Thermal103x199 = '910-300-600';
    case Thermal103x150 = '910-300-400';
}
