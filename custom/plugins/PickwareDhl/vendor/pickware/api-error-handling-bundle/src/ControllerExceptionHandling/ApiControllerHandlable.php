<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ApiErrorHandlingBundle\ControllerExceptionHandling;

use Pickware\HttpUtils\JsonApi\ApiControllerHandlable as HttpUtilsApiControllerHandlable;

/**
 * @deprecated will be removed in 4.0.0. Use Pickware\HttpUtils\JsonApi\ApiControllerHandlable instead
 */
interface ApiControllerHandlable extends HttpUtilsApiControllerHandlable {}
