<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA5vvw6g7hmrmq;

use Psr\Clock\ClockInterface;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Util\Hasher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Verifies the signature PayPal adds to every webhook delivery
 *
 * @see https://developer.paypal.com/api/rest/webhooks/rest/#link-selfverificationmethod
 */
#[Package('checkout')]
class PaypalWebhookSignatureValidator
{
    public const HEADER_TRANSMISSION_ID = 'paypal-transmission-id';
    public const HEADER_TRANSMISSION_TIME = 'paypal-transmission-time';
    public const HEADER_TRANSMISSION_SIG = 'paypal-transmission-sig';
    public const HEADER_CERT_URL = 'paypal-cert-url';
    public const HEADER_AUTH_ALGO = 'paypal-auth-algo';

    /**
     * PayPal resends a failed delivery for 3 days with its original transmission time, one day is added as a margin.
     * Deliveries further apart from the current time are rejected, so a captured delivery can't be replayed later on
     */
    public const MAX_TRANSMISSION_TIME_DRIFT = 4 * 24 * 60 * 60;

    private const DEFAULT_AUTH_ALGO = 'SHA256withRSA';

    private const ALLOWED_CERT_HOSTS = [
        'api.paypal.com',
        'api.sandbox.paypal.com',
    ];

    /**
     * Neither subject nor chain of the certificate are checked and OpenSSL also finds a PEM inside e.g. an HTML body,
     * so only the path PayPal serves its certificates from is trusted, in any API version
     */
    private const CERT_PATH_PATTERN = '#^/v\d+/notifications/certs/[\w-]+$#';

    /**
     * The URL is sent by the unauthenticated webhook request, so what the response may cost is bounded here.
     * The certificate chain PayPal serves is ~8 kB of PEM.
     */
    private const MAX_CERTIFICATE_BYTES = 64 * 1024;

    /**
     * PayPal issues a URL per certificate, so a rotation never invalidates a cache entry
     */
    private const PUBLIC_KEY_CACHE_TTL = 86400;

    private const PUBLIC_KEY_CACHE_KEY_PREFIX = 'swag_security_paypal_webhook_public_key_';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @param list<string> $webhookIds IDs of the webhooks the request may have been sent for, a signature for any of them is accepted
     *
     * @throws PaypalWebhookSignatureException
     */
    public function validate(Request $request, array $webhookIds): void
    {
        if ($webhookIds === []) {
            throw PaypalWebhookSignatureException::webhookIdNotRegistered();
        }

        $transmissionId = $this->getRequiredHeader($request, self::HEADER_TRANSMISSION_ID);
        $transmissionTime = $this->getRequiredHeader($request, self::HEADER_TRANSMISSION_TIME);
        $signature = $this->getRequiredHeader($request, self::HEADER_TRANSMISSION_SIG);
        $certUrl = $this->getRequiredHeader($request, self::HEADER_CERT_URL);
        $algorithm = $this->resolveAlgorithm((string) $request->headers->get(self::HEADER_AUTH_ALGO, self::DEFAULT_AUTH_ALGO));

        $this->validateTransmissionTime($transmissionTime);

        $signature = \base64_decode($signature, true);
        if ($signature === false || $signature === '') {
            throw PaypalWebhookSignatureException::invalidHeader(self::HEADER_TRANSMISSION_SIG, 'Not encoded in Base64');
        }

        $publicKey = $this->getPublicKey($certUrl);
        $crc = \sprintf('%u', \crc32($request->getContent()));

        foreach ($webhookIds as $webhookId) {
            $message = \implode('|', [$transmissionId, $transmissionTime, $webhookId, $crc]);

            if (\openssl_verify($message, $signature, $publicKey, $algorithm) === 1) {
                return;
            }
        }

        throw PaypalWebhookSignatureException::signatureMismatch();
    }

    /**
     * Loads the cache entry: the public key of the certificate in PEM format, which expires with the certificate at
     * the latest. Throwing skips the cache entry, so an unusable certificate is fetched again for the next delivery.
     *
     * @throws PaypalWebhookSignatureException
     */
    protected function loadPublicKey(string $certUrl, ItemInterface $item): string
    {
        $certificate = $this->fetchCertificate($certUrl);

        // both only regard the first certificate of the served chain, which is the one PayPal signs with
        $validity = \openssl_x509_parse($certificate);
        $publicKey = \openssl_pkey_get_public($certificate);
        $publicKey = $publicKey !== false ? \openssl_pkey_get_details($publicKey) : false;

        if (!\is_array($validity) || !isset($validity['validFrom_time_t'], $validity['validTo_time_t'])
            || !\is_array($publicKey) || !\is_string($publicKey['key'] ?? null)
        ) {
            throw PaypalWebhookSignatureException::certificateUnavailable($certUrl, 'Response contains no usable certificate');
        }

        $now = $this->clock->now()->getTimestamp();
        $validFrom = (int) $validity['validFrom_time_t'];
        $validTo = (int) $validity['validTo_time_t'];

        if ($now < $validFrom) {
            throw PaypalWebhookSignatureException::certificateUnavailable($certUrl, \sprintf('Certificate is not valid before %s', $this->formatTimestamp($validFrom)));
        }

        if ($now >= $validTo) {
            throw PaypalWebhookSignatureException::certificateUnavailable($certUrl, \sprintf('Certificate expired at %s', $this->formatTimestamp($validTo)));
        }

        $item->expiresAfter(\min(self::PUBLIC_KEY_CACHE_TTL, $validTo - $now));

        return $publicKey['key'];
    }

    private function getRequiredHeader(Request $request, string $header): string
    {
        $value = (string) $request->headers->get($header);
        if ($value === '') {
            throw PaypalWebhookSignatureException::missingHeader($header);
        }

        return $value;
    }

    private function resolveAlgorithm(string $authAlgo): int
    {
        // SHA-1 is not supported, as PayPal does not use it and OpenSSL 3 may reject it
        return match (\strtoupper($authAlgo)) {
            'SHA256WITHRSA' => \OPENSSL_ALGO_SHA256,
            'SHA384WITHRSA' => \OPENSSL_ALGO_SHA384,
            'SHA512WITHRSA' => \OPENSSL_ALGO_SHA512,
            default => throw PaypalWebhookSignatureException::invalidHeader(self::HEADER_AUTH_ALGO, \sprintf('Unsupported algorithm "%s"', $authAlgo)),
        };
    }

    private function validateTransmissionTime(string $transmissionTime): void
    {
        try {
            $timestamp = (new \DateTimeImmutable($transmissionTime))->getTimestamp();
        } catch (\Exception) {
            throw PaypalWebhookSignatureException::invalidHeader(self::HEADER_TRANSMISSION_TIME, 'Not a valid date');
        }

        if (\abs($this->clock->now()->getTimestamp() - $timestamp) > self::MAX_TRANSMISSION_TIME_DRIFT) {
            throw PaypalWebhookSignatureException::invalidHeader(
                self::HEADER_TRANSMISSION_TIME,
                \sprintf('Deviates more than %d seconds from the current time', self::MAX_TRANSMISSION_TIME_DRIFT),
            );
        }
    }

    private function getPublicKey(string $certUrl): \OpenSSLAsymmetricKey
    {
        $certUrl = $this->normalizeCertUrl($certUrl);

        $publicKey = \openssl_pkey_get_public($this->cache->get(
            self::PUBLIC_KEY_CACHE_KEY_PREFIX . Hasher::hash($certUrl),
            fn (ItemInterface $item): string => $this->loadPublicKey($certUrl, $item),
        ));

        if ($publicKey === false) {
            throw PaypalWebhookSignatureException::certificateUnavailable($certUrl, 'Invalid cache entry');
        }

        return $publicKey;
    }

    /**
     * Rebuilds the URL from its validated parts, so the request can't reach another host than the validated one
     */
    private function normalizeCertUrl(string $certUrl): string
    {
        $parts = \parse_url($certUrl);

        if (!\is_array($parts)
            || \strtolower($parts['scheme'] ?? '') !== 'https'
            || !\in_array(\strtolower($parts['host'] ?? ''), self::ALLOWED_CERT_HOSTS, true)
            || isset($parts['port']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !\preg_match(self::CERT_PATH_PATTERN, $parts['path'] ?? '')
        ) {
            throw PaypalWebhookSignatureException::invalidCertificateUrl($certUrl);
        }

        return \sprintf('https://%s%s', \strtolower($parts['host'] ?? ''), $parts['path'] ?? '');
    }

    private function fetchCertificate(string $certUrl): string
    {
        try {
            $response = $this->httpClient->request('GET', $certUrl, [
                // the host has been validated, a redirect could lead anywhere
                'max_redirects' => 0,
                'timeout' => 10,
                // throwing aborts the transfer
                'on_progress' => static function (int $downloaded, int $size) use ($certUrl): void {
                    if ($downloaded > self::MAX_CERTIFICATE_BYTES || $size > self::MAX_CERTIFICATE_BYTES) {
                        throw PaypalWebhookSignatureException::certificateUnavailable($certUrl, \sprintf('Response exceeds %d bytes', self::MAX_CERTIFICATE_BYTES));
                    }
                },
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode !== Response::HTTP_OK) {
                throw PaypalWebhookSignatureException::certificateUnavailable($certUrl, \sprintf('Unexpected status code %d', $statusCode));
            }

            return $response->getContent();
        } catch (ExceptionInterface $e) {
            $previous = $e->getPrevious();
            if ($previous instanceof PaypalWebhookSignatureException) {
                throw $previous;
            }

            throw PaypalWebhookSignatureException::certificateUnavailable($certUrl, $e->getMessage(), $e);
        }
    }

    private function formatTimestamp(int $timestamp): string
    {
        return (new \DateTimeImmutable('@' . $timestamp))->format(\DATE_ATOM);
    }
}
