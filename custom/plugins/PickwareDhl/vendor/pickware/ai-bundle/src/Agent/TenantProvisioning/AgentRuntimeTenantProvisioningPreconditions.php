<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\TenantProvisioning;

use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Everything a shop needs before it can own a tenant of the agents platform at all. Both the
 * synchronous and the queued provisioning path ask this first, so neither starts work that could
 * only fail.
 */
class AgentRuntimeTenantProvisioningPreconditions
{
    /**
     * Turning a configured address into its canonical form is pure, while the callers are not: a
     * shop event resolves once per event, and an unusable configuration would log once per event
     * with it. Only this part is remembered — whether the feature is active is asked every time,
     * because that answer changes while the process runs.
     *
     * @var array<string, string|null>
     */
    private array $resolvedAsciiHttpUrls = [];

    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
        private readonly LoggerInterface $logger,
        private readonly string $internalAppUrl,
        #[Autowire(param: 'pickware_ai.public_url')]
        private readonly string $publicUrl,
    ) {}

    /**
     * The address this shop answers on, ready to be provisioned for.
     *
     * Asked without an argument on purpose: the configured public URL is not comparable with a
     * recorded address until it has been through the same resolution, and that is this class's to
     * know rather than every caller's.
     *
     * @return string|null The shop address, or null if this shop cannot have a tenant
     */
    public function resolveOwnShopUrl(): ?string
    {
        return $this->resolveProvisionableShopUrl($this->publicUrl);
    }

    /**
     * Whether an address recorded earlier is still the one this shop answers on.
     *
     * Two spellings of one address must not read as two addresses, which is why both sides go
     * through the same resolution before they are compared.
     */
    public function answersOn(string $shopUrl): bool
    {
        $ownShopUrl = $this->resolveOwnShopUrl();

        return $ownShopUrl !== null && $this->resolveProvisionableShopUrl($shopUrl) === $ownShopUrl;
    }

    /**
     * @return string|null The shop address the runtime authenticates back against, or null if this shop cannot have a tenant
     */
    public function resolveProvisionableShopUrl(string $shopUrl): ?string
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            return null;
        }

        // The runtime authenticates back against this address, so a relative or host-less value would leave it with nowhere to send its credentials.
        $asciiShopUrl = $this->resolveAsciiHttpUrl($shopUrl, 'the shop URL');
        if ($asciiShopUrl === null) {
            return null;
        }

        if ($this->resolveAsciiHttpUrl($this->internalAppUrl, 'the internal Pickware AI app URL') === null) {
            return null;
        }

        return $asciiShopUrl;
    }

    /**
     * Said out loud, because every caller of this class treats "cannot have a tenant" as nothing to
     * do — which is right, but leaves a misconfigured shop with no agents and no explanation.
     */
    private function logUnusableConfiguration(string $reason): void
    {
        // At error level because the default channel writes nothing below it, and a record nobody
        // can read is the same as the silence this exists to prevent. Remembering the resolution
        // above is what keeps one misconfigured shop from writing this per order it places.
        $this->logger->error(sprintf('This shop cannot own a Pickware AI agents tenant: %s', $reason));
    }

    /**
     * @return string|null The url with its host in punycode, or null (with the reason logged) if it is unusable
     */
    private function resolveAsciiHttpUrl(string $url, string $subject): ?string
    {
        // Keyed by the address asked about, because the queued provisioning asks about one the shop
        // may no longer answer on.
        if (array_key_exists($url, $this->resolvedAsciiHttpUrls)) {
            return $this->resolvedAsciiHttpUrls[$url];
        }

        $this->resolvedAsciiHttpUrls[$url] = $this->resolveAsciiHttpUrlOnce($url, $subject);

        return $this->resolvedAsciiHttpUrls[$url];
    }

    /**
     * @return string|null The url with its host in punycode, or null (with the reason logged) if it is unusable
     */
    private function resolveAsciiHttpUrlOnce(string $url, string $subject): ?string
    {
        $trimmedUrl = trim($url);
        $host = parse_url($trimmedUrl, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            $this->logUnusableConfiguration(sprintf('%s has no host, so it cannot be an absolute http(s) address.', $subject));

            return null;
        }

        // A shop's domain may be an IDN, which URL validation rejects and some HTTP clients cannot resolve.
        $asciiHost = idn_to_ascii($host, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);
        if ($asciiHost === false) {
            $this->logUnusableConfiguration(sprintf('%s has a host that cannot be converted to punycode.', $subject));

            return null;
        }

        $asciiUrl = $this->replaceHost($trimmedUrl, $host, $asciiHost);
        if ($asciiUrl === null) {
            $this->logUnusableConfiguration(sprintf('%s has a host that could not be replaced with its punycode form.', $subject));

            return null;
        }

        if (!$this->isAbsoluteHttpUrl($asciiUrl)) {
            $this->logUnusableConfiguration(sprintf('%s is not an absolute http(s) URL.', $subject));

            return null;
        }

        return $this->canonicalize($asciiUrl);
    }

    /**
     * The shop records the address it published for and re-provisions from scratch when it changes,
     * so two spellings of the same address must not read as two addresses. The agents platform
     * derives the tenant from the URL's origin, which is exactly what this keeps stable.
     */
    private function canonicalize(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            $lowercasedHost = mb_strtolower($host);
            $url = $this->replaceHost($url, $host, $lowercasedHost) ?? $url;
        }

        return rtrim($url, '/');
    }

    private function replaceHost(string $url, string $host, string $asciiHost): ?string
    {
        if ($host === $asciiHost) {
            return $url;
        }

        $authorityStart = mb_strpos($url, '//');
        $hostPosition = mb_strpos($url, $host, $authorityStart === false ? 0 : $authorityStart + 2);
        if ($hostPosition === false) {
            return null;
        }

        return mb_substr($url, 0, $hostPosition) . $asciiHost . mb_substr($url, $hostPosition + mb_strlen($host));
    }

    private function isAbsoluteHttpUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }
}
