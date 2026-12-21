<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Diagnostics;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Names the secrets a response of the current request hands out, so the request diagnostic log never persists them.
 */
#[AutoconfigureTag]
interface GraphQLRequestDiagnosticSecretSource
{
    /**
     * @return list<string>
     */
    public function secretsHandedOutInCurrentRequest(): array;
}
