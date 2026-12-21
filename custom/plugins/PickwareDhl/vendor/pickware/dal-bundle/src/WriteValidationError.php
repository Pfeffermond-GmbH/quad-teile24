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

use Throwable;

/**
 * Marks an exception as the rejection of a write by a validation rule, as opposed to a defect. It carries no HTTP
 * semantics on purpose: whether such a rejection is a client error depends on who authored the write, which only the
 * boundary knows.
 *
 * Implement this only on an exception that a write validation subscriber raises. Where a domain exception class is
 * also thrown by ordinary services, split off a dedicated validation exception instead of marking the shared class.
 */
interface WriteValidationError extends Throwable {}
