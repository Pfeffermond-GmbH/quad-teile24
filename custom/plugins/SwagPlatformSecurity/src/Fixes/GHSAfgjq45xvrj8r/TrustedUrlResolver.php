<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfgjq45xvrj8r;

use Shopware\Core\Content\Media\MediaException;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * @internal
 *
 * Patches GHSA-fgjq-45xv-rj8r.
 */
#[Package('discovery')]
class TrustedUrlResolver
{
    public const BLOCKED_SUBNETS = [...IpUtils::PRIVATE_SUBNETS, '192.0.0.0/24'];

    /**
     * @var \Closure(string): list<string>
     */
    private readonly \Closure $dnsResolver;

    /**
     * @param (\Closure(string): list<string>)|null $dnsResolver
     */
    public function __construct(
        ?\Closure $dnsResolver = null,
        private readonly bool $rejectPrivateRanges = true,
    ) {
        $this->dnsResolver = $dnsResolver ?? static function (string $host): array {
            $ips = [];

            $records = @dns_get_record($host, \DNS_A | \DNS_AAAA);
            if (\is_array($records)) {
                foreach ($records as $record) {
                    $ip = $record['ip'] ?? $record['ipv6'] ?? null;
                    if (\is_string($ip) && $ip !== '') {
                        $ips[] = $ip;
                    }
                }
            }

            if ($ips === []) {
                // gethostbyname() reads the hosts file, dns_get_record() does not
                $ip = @gethostbyname($host);
                if ($ip !== $host && filter_var($ip, \FILTER_VALIDATE_IP) !== false) {
                    $ips[] = $ip;
                }
            }

            return $ips;
        };
    }

    /**
     * @throws MediaException
     *
     * @return array{host: string, ip: string}
     */
    public function resolve(string $url): array
    {
        $scheme = parse_url($url, \PHP_URL_SCHEME);
        if ($scheme !== 'http' && $scheme !== 'https') {
            throw MediaException::illegalUrl($url);
        }

        $host = parse_url($url, \PHP_URL_HOST);
        if (!\is_string($host) || $host === '') {
            throw MediaException::illegalUrl($url);
        }
        $host = trim($host, '[]');

        $addresses = [];
        if (filter_var($host, \FILTER_VALIDATE_IP) !== false) {
            $addresses[] = $host;
        } else {
            foreach (($this->dnsResolver)($host) as $ip) {
                if (filter_var($ip, \FILTER_VALIDATE_IP) !== false) {
                    $addresses[] = $ip;
                }
            }
        }

        if ($addresses === []) {
            throw MediaException::illegalUrl($url);
        }

        if ($this->rejectPrivateRanges) {
            foreach ($addresses as $ip) {
                if (IpUtils::checkIp($ip, self::BLOCKED_SUBNETS)) {
                    throw MediaException::illegalUrl($url);
                }
            }
        }

        return ['host' => $host, 'ip' => $addresses[0]];
    }
}
