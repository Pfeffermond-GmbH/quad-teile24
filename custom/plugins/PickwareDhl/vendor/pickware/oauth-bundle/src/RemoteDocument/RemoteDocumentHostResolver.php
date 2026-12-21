<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\RemoteDocument;

/**
 * DNS abstraction so {@see RemoteDocumentSsrfGuard} can be tested without hitting real DNS, and so
 * remote document fetches can pin curl's connection to the resolved IPs (defeating DNS rebinding
 * between the SSRF check and the actual TCP connection).
 */
interface RemoteDocumentHostResolver
{
    /**
     * @return list<string> non-empty list of A/AAAA records for `$host`. MUST throw on failure.
     * @throws RemoteDocumentException with kind=fetch_failed when DNS resolution fails entirely.
     */
    public function resolve(string $host): array;
}
