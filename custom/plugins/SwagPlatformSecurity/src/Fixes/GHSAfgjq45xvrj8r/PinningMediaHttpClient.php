<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfgjq45xvrj8r;

use Shopware\Core\Framework\Log\Package;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;

/**
 * @internal
 *
 * Patches GHSA-fgjq-45xv-rj8r for the `external-link` HEAD probe. Decorating the shared media client avoids
 * touching `MediaUploadService`, whose constructor signature drifts across 6.7 patch releases.
 */
#[Package('discovery')]
final class PinningMediaHttpClient implements HttpClientInterface
{
    /**
     * NoPrivateNetworkHttpClient hands out an AsyncResponse that only its own stream() can consume, so both
     * request() and stream() must go through this client, never through $inner.
     */
    private readonly HttpClientInterface $client;

    public function __construct(
        private readonly HttpClientInterface $inner,
        private readonly TrustedUrlResolver $resolver,
        private readonly bool $rejectPrivateRanges = true,
    ) {
        $this->client = $rejectPrivateRanges
            ? new NoPrivateNetworkHttpClient($inner, TrustedUrlResolver::BLOCKED_SUBNETS)
            : $inner;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        $resolved = $this->resolver->resolve($url);
        $options['resolve'] = ($options['resolve'] ?? []) + [$resolved['host'] => $resolved['ip']];

        return $this->client->request($method, $url, $options);
    }

    public function stream(ResponseInterface|iterable $responses, ?float $timeout = null): ResponseStreamInterface
    {
        return $this->client->stream($responses, $timeout);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function withOptions(array $options): static
    {
        return new self($this->inner->withOptions($options), $this->resolver, $this->rejectPrivateRanges);
    }
}
