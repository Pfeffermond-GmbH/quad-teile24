<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ApiErrorHandlingBundle;

use Attribute;

// Makes the exception be reported to Sentry when it is thrown while handling a webhook and this is the last retry
// attempt, even though the exception is normally not reported to Sentry (e.g. because it has a log level of INFO)
#[Attribute(Attribute::TARGET_CLASS)]
class ShouldBeReportedOnLastRetryAttempt {}
