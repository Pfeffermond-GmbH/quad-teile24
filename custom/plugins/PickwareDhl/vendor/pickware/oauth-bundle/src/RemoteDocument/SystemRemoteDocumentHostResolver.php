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
 * Default {@see RemoteDocumentHostResolver} implementation backed by libc / systemd-resolved via
 * `dns_get_record`. Returns the union of A and AAAA records so the SSRF guard can validate
 * every address the kernel might end up connecting to.
 */
class SystemRemoteDocumentHostResolver implements RemoteDocumentHostResolver
{
    public function resolve(string $host): array
    {
        // `parse_url` returns IPv6 hosts wrapped in brackets ("[::1]"); both `filter_var` and
        // `dns_get_record` reject the bracketed form, so strip them before either check.
        $bareHost = (str_starts_with($host, '[') && str_ends_with($host, ']')) ? mb_substr($host, 1, -1) : $host;

        // If the host is already an IP literal, short-circuit; PHP's `dns_get_record` rejects them.
        if (filter_var($bareHost, FILTER_VALIDATE_IP) !== false) {
            return [$bareHost];
        }

        // `dns_get_record` returns false on failure and emits a PHP warning. We swallow the
        // warning via a scoped error handler so callers see a clean RemoteDocumentException rather than
        // a leaked notice in the logs / response.
        $aRecords = $this->fetchDnsRecords($bareHost, DNS_A);
        $aaaaRecords = $this->fetchDnsRecords($bareHost, DNS_AAAA);

        $addresses = [];
        foreach ($aRecords as $record) {
            if (isset($record['ip']) && is_string($record['ip'])) {
                $addresses[] = $record['ip'];
            }
        }
        foreach ($aaaaRecords as $record) {
            if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        if ($addresses === []) {
            throw RemoteDocumentException::fetchFailed(sprintf('DNS resolution returned no A/AAAA records for "%s".', $host));
        }

        return array_values(array_unique($addresses));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchDnsRecords(string $host, int $type): array
    {
        set_error_handler(static fn(): bool => true);
        try {
            $records = dns_get_record($host, $type);
        } finally {
            restore_error_handler();
        }

        return is_array($records) ? $records : [];
    }
}
