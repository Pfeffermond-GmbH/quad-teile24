<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSArrc3p9vx5373;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Shopware\Core\Framework\App\Hmac\Guzzle\AuthMiddleware;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('framework')]
final class PinningWebhookHttpClient extends Client
{
    public const WEBHOOK_MODE = 'webhook';

    public const APP_SYSTEM_MODE = 'app_system';

    private const MAX_REDIRECTS = 5;

    public function __construct(
        private readonly ClientInterface $inner,
        private readonly WebhookTargetValidator $targetValidator,
        private readonly string $mode = self::WEBHOOK_MODE,
    ) {
        parent::__construct();
    }

    /**
     * @param array<string, mixed> $options
     */
    public function send(RequestInterface $request, array $options = []): ResponseInterface
    {
        return $this->sendAsync($request, $options)->wait();
    }

    /**
     * @param array<string, mixed> $options
     */
    public function sendAsync(RequestInterface $request, array $options = []): PromiseInterface
    {
        try {
            return $this->sendAsyncWithRedirects($request, $options);
        } catch (RequestException $e) {
            return Create::rejectionFor($e);
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    public function request(string $method, $uri = '', array $options = []): ResponseInterface
    {
        return $this->requestAsync($method, $uri, $options)->wait();
    }

    /**
     * @param array<string, mixed> $options
     */
    public function requestAsync(string $method, $uri = '', array $options = []): PromiseInterface
    {
        $uri = $this->resolveUri($uri, $options);

        try {
            return $this->requestAsyncWithRedirects($method, $uri, $options);
        } catch (RequestException $e) {
            return Create::rejectionFor($e);
        }
    }

    public function getConfig(?string $option = null): mixed
    {
        return $this->inner->getConfig($option);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function sendAsyncWithRedirects(RequestInterface $request, array $options, int $redirects = 0): PromiseInterface
    {
        [$request, $options] = $this->prepareRequest($request, $options);

        return $this->inner->sendAsync($request, $options)->then(function (ResponseInterface $response) use ($request, $options, $redirects): ResponseInterface|PromiseInterface {
            $location = $response->getHeaderLine('Location');
            if (!\in_array($response->getStatusCode(), [301, 302, 303, 307, 308], true) || $location === '') {
                return $response;
            }

            if ($redirects >= self::MAX_REDIRECTS) {
                throw $this->requestException($request, 'Maximum redirects exceeded.');
            }

            [$redirectRequest, $options] = $this->createRedirectRequest($request, $response->getStatusCode(), $location, $options);

            return $this->sendAsyncWithRedirects($redirectRequest, $options, $redirects + 1);
        });
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array{RequestInterface, array<string, mixed>}
     */
    private function prepareRequest(RequestInterface $request, array $options): array
    {
        $target = $this->targetValidator->validate((string) $request->getUri(), $this->mode);
        if ($target === null) {
            throw $this->requestException($request, $this->mode === self::WEBHOOK_MODE ? 'Webhook target is not allowed.' : 'App system target is not allowed.');
        }

        $request = $request->withUri($request->getUri()->withHost($target->host));

        $options['allow_redirects'] = false;
        $curlOptions = $options['curl'] ?? [];
        $curlOptions = \is_array($curlOptions) ? $curlOptions : [];
        $resolvePins = $curlOptions[\CURLOPT_RESOLVE] ?? [];
        $resolvePins = \is_array($resolvePins) ? $resolvePins : [];
        $resolvePins[] = \sprintf('%s:%d:%s', $target->host, $target->port, str_contains($target->ip, ':') ? \sprintf('[%s]', $target->ip) : $target->ip);
        $curlOptions[\CURLOPT_RESOLVE] = $resolvePins;
        $options['curl'] = $curlOptions;

        return [$request, $options];
    }

    /**
     * @param array<string, mixed> $options
     */
    private function requestAsyncWithRedirects(string $method, \Psr\Http\Message\UriInterface $uri, array $options, int $redirects = 0): PromiseInterface
    {
        [$request, $options] = $this->prepareRequest(new \GuzzleHttp\Psr7\Request($method, $uri), $options);

        return $this->inner->requestAsync($method, $request->getUri(), $options)->then(function (ResponseInterface $response) use ($request, $options, $redirects): ResponseInterface|PromiseInterface {
            $location = $response->getHeaderLine('Location');
            if (!\in_array($response->getStatusCode(), [301, 302, 303, 307, 308], true) || $location === '') {
                return $response;
            }

            if ($redirects >= self::MAX_REDIRECTS) {
                throw $this->requestException($request, 'Maximum redirects exceeded.');
            }

            [$redirectRequest, $options] = $this->createRedirectRequest($request, $response->getStatusCode(), $location, $options);

            return $this->requestAsyncWithRedirects($redirectRequest->getMethod(), $redirectRequest->getUri(), $options, $redirects + 1);
        });
    }

    /**
     * @param array<string, mixed> $options
     */
    private function resolveUri(string|\Psr\Http\Message\UriInterface $uri, array $options): \Psr\Http\Message\UriInterface
    {
        $uri = Utils::uriFor($uri);
        if (!\array_key_exists('base_uri', $options)) {
            return $uri;
        }

        $baseUri = $options['base_uri'];

        return $baseUri === null ? $uri : UriResolver::resolve(Utils::uriFor($baseUri), $uri);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array{RequestInterface, array<string, mixed>}
     */
    private function createRedirectRequest(RequestInterface $request, int $statusCode, string $location, array $options = []): array
    {
        $uri = UriResolver::resolve($request->getUri(), new Uri($location));
        $crossOrigin = $uri->getScheme() !== $request->getUri()->getScheme()
            || $uri->getHost() !== $request->getUri()->getHost()
            || $this->effectivePort($uri) !== $this->effectivePort($request->getUri());
        $redirect = $request->withUri($uri);

        if (($statusCode === 303 && $request->getMethod() !== 'HEAD')
            || (\in_array($statusCode, [301, 302], true) && !\in_array($request->getMethod(), ['GET', 'HEAD'], true))) {
            $redirect = $redirect
                ->withMethod('GET')
                ->withBody(Utils::streamFor(''))
                ->withoutHeader('Content-Length')
                ->withoutHeader('Transfer-Encoding');
        }

        if ($crossOrigin) {
            $redirect = $redirect->withoutHeader('Authorization')->withoutHeader('Cookie');
            unset($options['auth']);
            unset($options[AuthMiddleware::APP_REQUEST_TYPE]);

            if (isset($options['headers']) && \is_array($options['headers'])) {
                foreach ($options['headers'] as $name => $_) {
                    if (\is_string($name) && \in_array(strtolower($name), ['authorization', 'cookie'], true)) {
                        unset($options['headers'][$name]);
                    }
                }
            }
        }

        return [$redirect, $options];
    }

    private function effectivePort(\Psr\Http\Message\UriInterface $uri): ?int
    {
        if ($uri->getPort() !== null) {
            return $uri->getPort();
        }

        return match ($uri->getScheme()) {
            'http' => 80,
            'https' => 443,
            default => null,
        };
    }

    private function requestException(RequestInterface $request, string $message): RequestException
    {
        return new RequestException($message, $request);
    }
}
