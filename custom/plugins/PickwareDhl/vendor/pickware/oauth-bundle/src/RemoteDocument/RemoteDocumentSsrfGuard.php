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

use InvalidArgumentException;

/**
 * Defends OAuth remote-document fetches against Server-Side Request Forgery: the AS makes
 * outbound HTTP requests to URLs the caller or the fetched client metadata controls, so those URLs
 * must not reach back into the operator's private network or cloud metadata endpoints.
 *
 * Two defences run together: a syntactic one on the URL (HTTPS only, no IP literals into private
 * space) and a semantic one on the resolved DNS addresses (every A/AAAA record must be public).
 * The fetcher pins the TCP connection to the same resolved IP so DNS rebinding between this
 * check and the actual connect cannot bypass it.
 *
 * The `PICKWARE_OAUTH_REMOTE_DOCUMENT_INSECURE_TEST_HOSTS` env var declares a comma-separated list of
 * hostnames whose URL-shape, IP, and TLS-certificate checks are relaxed: the scheme constraint
 * drops to allow HTTP and the public-IP requirement is waived. Structural checks (length,
 * parseability, no fragment, no userinfo) still apply. This is intended exclusively for
 * acceptance-test environments hosting in-process CIMD/JWKS fixtures on `localhost`; leave the env
 * unset in production.
 */
class RemoteDocumentSsrfGuard
{
    private const CARRIER_GRADE_NAT_CIDR = '100.64.0.0/10';
    private const IPV4_MAPPED_IPV6_CIDR = '::ffff:0.0.0.0/96';

    /** @var list<string> */
    private readonly array $insecureTestHosts;

    /**
     * @param list<string> $insecureTestHosts
     */
    public function __construct(
        array $insecureTestHosts = [],
    ) {
        $this->insecureTestHosts = array_values(array_filter(
            array_map(static fn(string $host): string => mb_strtolower(trim($host)), $insecureTestHosts),
            static fn(string $host): bool => $host !== '',
        ));
    }

    /**
     * @return array{host: string, port: int, path: string} normalized URL components for the fetcher.
     * @throws RemoteDocumentException with kind=untrusted_url
     */
    public function validateUrl(
        string $url,
        int $maxLength,
        string $documentLabel = 'remote document',
    ): array {
        if ($url === '' || mb_strlen($url) > $maxLength) {
            throw RemoteDocumentException::untrustedUrl(sprintf(
                '%s URL must be 1..%d characters long.',
                $documentLabel,
                $maxLength,
            ));
        }

        $parsed = parse_url($url);
        if ($parsed === false || !isset($parsed['scheme'], $parsed['host'])) {
            throw RemoteDocumentException::untrustedUrl(sprintf('%s URL "%s" must be an absolute URI.', $documentLabel, $url));
        }

        $host = $parsed['host'];
        $isInsecureTestHost = $this->isInsecureTestHost($host);
        // RFC 3986 §3.1: URI schemes are case-insensitive. Normalize once so both the HTTPS
        // allowlist and the default-port calculation accept e.g. `HTTPS://...` from clients.
        $scheme = mb_strtolower($parsed['scheme']);

        if ($scheme !== 'https' && !($isInsecureTestHost && $scheme === 'http')) {
            throw RemoteDocumentException::untrustedUrl(sprintf('%s URL "%s" must use HTTPS.', $documentLabel, $url));
        }

        if (isset($parsed['fragment'])) {
            throw RemoteDocumentException::untrustedUrl(sprintf('%s URL "%s" must not contain a fragment.', $documentLabel, $url));
        }

        if (isset($parsed['user']) || isset($parsed['pass'])) {
            throw RemoteDocumentException::untrustedUrl(sprintf('%s URL "%s" must not contain userinfo.', $documentLabel, $url));
        }

        if (!isset($parsed['path']) || $parsed['path'] === '') {
            throw RemoteDocumentException::untrustedUrl(sprintf('%s URL "%s" must contain a path component.', $documentLabel, $url));
        }

        foreach (explode('/', $parsed['path']) as $pathSegment) {
            if ($pathSegment === '.' || $pathSegment === '..') {
                throw RemoteDocumentException::untrustedUrl(sprintf(
                    '%s URL "%s" must not contain single-dot or double-dot path segments.',
                    $documentLabel,
                    $url,
                ));
            }
        }

        // `parse_url` returns IPv6 literals wrapped in brackets ("[::1]"); strip them for the IP check.
        $hostForIpCheck = (str_starts_with($host, '[') && str_ends_with($host, ']')) ? mb_substr($host, 1, -1) : $host;

        // If the host is itself an IP literal, validate it directly. This is the faster of the two
        // SSRF guards: an attacker who crafts `https://10.0.0.1/...` never reaches DNS resolution.
        // Insecure-test hosts skip the IP-literal check so a fixture URL can target localhost.
        if (!$isInsecureTestHost && filter_var($hostForIpCheck, FILTER_VALIDATE_IP) !== false) {
            $this->assertPublicIp($hostForIpCheck);
        }

        $port = $parsed['port'] ?? ($scheme === 'http' ? 80 : 443);
        $path = $parsed['path'] . (isset($parsed['query']) ? '?' . $parsed['query'] : '');

        return [
            'host' => $host,
            'port' => $port,
            'path' => $path,
        ];
    }

    /**
     * @param list<string> $resolvedAddresses
     * @param string|null $host the hostname being validated; when supplied and present in the
     *                          insecure-test allowlist, all IP-public checks are skipped.
     * @throws RemoteDocumentException with kind=untrusted_url when any address is non-public.
     */
    public function assertResolvedAddressesArePublic(array $resolvedAddresses, ?string $host = null): void
    {
        if ($resolvedAddresses === []) {
            throw RemoteDocumentException::untrustedUrl('Refusing to connect: no resolved addresses to validate.');
        }
        if ($host !== null && $this->isInsecureTestHost($host)) {
            return;
        }
        foreach ($resolvedAddresses as $ip) {
            $this->assertPublicIp($ip);
        }
    }

    private function assertPublicIp(string $ip): void
    {
        $isPublic = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        );

        if ($isPublic === false) {
            throw RemoteDocumentException::untrustedUrl(sprintf(
                'Refusing to connect to non-public address "%s".',
                $ip,
            ));
        }

        // `FILTER_FLAG_NO_RES_RANGE` covers RFC 6890 reserved ranges, but RFC 6598 carrier-grade
        // NAT (100.64.0.0/10) is not part of the filter and overlaps with public-looking IPs from
        // misconfigured upstream networks. Reject it explicitly.
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            if ($this->isIpInRange($ip, self::CARRIER_GRADE_NAT_CIDR)) {
                throw RemoteDocumentException::untrustedUrl(sprintf(
                    'Refusing to connect to carrier-grade NAT address "%s".',
                    $ip,
                ));
            }
        }

        // Reject IPv4-mapped IPv6 addresses pointing into private space (e.g. ::ffff:10.0.0.1) —
        // PHP's filter does not always catch this and curl will happily honour it.
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $packed = inet_pton($ip);
            // phpcs:disable Generic.PHP.ForbiddenFunctions.FoundWithAlternative -- raw bytes
            if (
                $packed !== false
                && strlen($packed) === 16
                && $this->isIpInRange($ip, self::IPV4_MAPPED_IPV6_CIDR)
            ) {
                $embedded = inet_ntop(substr($packed, 12));
                if (is_string($embedded)) {
                    $this->assertPublicIp($embedded);
                }
            }
            // phpcs:enable
        }
    }

    // phpcs:disable Generic.PHP.ForbiddenFunctions.FoundWithAlternative -- raw bytes
    private function isIpInRange(string $ip, string $cidr): bool
    {
        if (!str_contains($cidr, '/')) {
            throw new InvalidArgumentException(sprintf('CIDR range "%s" must contain a prefix length.', $cidr));
        }

        [$rangeIp, $prefixLength] = explode('/', $cidr, 2);
        $ipBytes = inet_pton($ip);
        $rangeBytes = inet_pton($rangeIp);
        if ($ipBytes === false) {
            throw new InvalidArgumentException(sprintf('IP address "%s" is invalid.', $ip));
        }
        if ($rangeBytes === false) {
            throw new InvalidArgumentException(sprintf('CIDR range "%s" contains an invalid IP address.', $cidr));
        }
        if (strlen($ipBytes) !== strlen($rangeBytes)) {
            throw new InvalidArgumentException(sprintf(
                'IP address "%s" and CIDR range "%s" must use the same IP version.',
                $ip,
                $cidr,
            ));
        }

        $maxBits = strlen($ipBytes) * 8;
        if (!ctype_digit($prefixLength)) {
            throw new InvalidArgumentException(sprintf('CIDR range "%s" contains an invalid prefix length.', $cidr));
        }

        $prefixLength = (int) $prefixLength;
        if ($prefixLength < 0 || $prefixLength > $maxBits) {
            throw new InvalidArgumentException(sprintf(
                'CIDR range "%s" must use a prefix length between 0 and %d.',
                $cidr,
                $maxBits,
            ));
        }

        $fullBytes = intdiv($prefixLength, 8);
        $remainingBits = $prefixLength % 8;
        if ($fullBytes > 0 && substr($ipBytes, 0, $fullBytes) !== substr($rangeBytes, 0, $fullBytes)) {
            return false;
        }
        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($ipBytes[$fullBytes]) & $mask) === (ord($rangeBytes[$fullBytes]) & $mask);
    }
    // phpcs:enable

    public function isInsecureTestHost(string $host): bool
    {
        if ($this->insecureTestHosts === []) {
            return false;
        }
        // IPv6 hosts come from `parse_url` wrapped in brackets; the env value is bare hostnames,
        // so normalise both sides before comparing.
        $normalised = mb_strtolower(trim($host, '[]'));

        return in_array($normalised, $this->insecureTestHosts, true);
    }
}
