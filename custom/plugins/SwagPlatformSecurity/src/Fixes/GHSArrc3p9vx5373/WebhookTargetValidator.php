<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSArrc3p9vx5373;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * @internal
 */
#[Package('framework')]
final readonly class WebhookTargetValidator
{
    public const ALLOW_UNENCRYPTED_TRAFFIC_CONFIG_KEY = 'SwagPlatformSecurity.config.allowUnencryptedWebhookTraffic';

    /**
     * @var list<string>
     */
    private const BLOCKED_SUBNETS = [
        ...IpUtils::PRIVATE_SUBNETS,
        '0.0.0.0/8', '100.64.0.0/10', '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
        '::/128', '::1/128', '64:ff9b::/96', '100::/64', '2001:db8::/32', 'fc00::/7', 'fe80::/10', 'ff00::/8',
    ];

    /**
     * @var \Closure(string): list<string>
     */
    private \Closure $dnsResolver;

    /**
     * @param list<string> $allowedPrivateIps
     * @param (\Closure(string): list<string>)|null $dnsResolver
     */
    public function __construct(
        private ?SystemConfigService $systemConfigService = null,
        private array $allowedPrivateIps = [],
        ?\Closure $dnsResolver = null,
        private ?bool $allowUnencryptedTraffic = null,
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
                $ip = @gethostbyname($host);
                if ($ip !== $host && filter_var($ip, \FILTER_VALIDATE_IP) !== false) {
                    $ips[] = $ip;
                }
            }

            return $ips;
        };
    }

    public function validate(string $url, string $mode = PinningWebhookHttpClient::WEBHOOK_MODE): ?WebhookTarget
    {
        $scheme = parse_url($url, \PHP_URL_SCHEME);
        $host = parse_url($url, \PHP_URL_HOST);
        $allowUnencryptedTraffic = $this->allowUnencryptedTraffic ?? $this->systemConfigService?->get(self::ALLOW_UNENCRYPTED_TRAFFIC_CONFIG_KEY) === true;
        if (($scheme !== 'https' && (!$allowUnencryptedTraffic || $scheme !== 'http')) || !\is_string($host) || $host === '') {
            return null;
        }

        $host = rtrim(strtolower($host), '.');
        $port = parse_url($url, \PHP_URL_PORT);
        $port = \is_int($port) ? $port : ($scheme === 'http' ? 80 : 443);
        $ipLiteral = trim($host, '[]');
        if (filter_var($ipLiteral, \FILTER_VALIDATE_IP) !== false) {
            if (($mode === PinningWebhookHttpClient::WEBHOOK_MODE && !$this->isAllowedPrivateIp($ipLiteral))
                || ($mode === PinningWebhookHttpClient::APP_SYSTEM_MODE && IpUtils::checkIp($ipLiteral, self::BLOCKED_SUBNETS) && !$this->isAllowedPrivateIp($ipLiteral))) {
                return null;
            }

            return new WebhookTarget($host, $port, $ipLiteral);
        }

        $addresses = ($this->dnsResolver)($host);
        $addresses = array_values(array_filter($addresses, static fn (mixed $ip): bool => \is_string($ip) && filter_var($ip, \FILTER_VALIDATE_IP) !== false));

        if ($addresses === []) {
            return null;
        }

        foreach ($addresses as $ip) {
            if (IpUtils::checkIp($ip, self::BLOCKED_SUBNETS) && !$this->isAllowedPrivateIp($ip)) {
                return null;
            }
        }

        return new WebhookTarget($host, $port, $addresses[0]);
    }

    private function isAllowedPrivateIp(string $ip): bool
    {
        return IpUtils::checkIp($ip, self::BLOCKED_SUBNETS) && \in_array($ip, $this->allowedPrivateIps, true);
    }
}
