<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Shopware\Core\Framework\Api\Util\AccessKeyHelper;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Contracts\Service\ResetInterface;

// The shop mints its signing secret itself; its tenant id is resolved by the agents platform from the shop's business platform identity and stored here after the first publish.
class AgentRuntimeShopIdentityProvider implements ResetInterface
{
    public const SHOP_ID_CONFIG_KEY = 'PickwareAiBundle.config.agentRuntimeShopId';
    public const SIGNING_SECRET_CONFIG_KEY = 'PickwareAiBundle.config.agentRuntimeSigningSecret';
    public const PREVIOUS_SIGNING_SECRET_CONFIG_KEY = 'PickwareAiBundle.config.agentRuntimePreviousSigningSecret';

    /**
     * @var array<string, string>
     */
    private array $memoizedValues = [];

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly FreshSystemConfigValueReader $configValueReader,
    ) {}

    public function hasIdentity(): bool
    {
        return $this->getShopId() !== '' && $this->hasUsableSigningSecret();
    }

    /** @return string The shop's tenant id on the agents platform, or '' while none was minted yet */
    public function getShopId(): string
    {
        return $this->readConfigValue(self::SHOP_ID_CONFIG_KEY);
    }

    /** @return string The HMAC secret the shop's platform requests are signed with, or '' while none was minted yet */
    public function getSigningSecret(): string
    {
        return $this->readConfigValue(self::SIGNING_SECRET_CONFIG_KEY);
    }

    // Must run inside the provisioning lock; the secret is minted once and kept stable so a retry re-publishes the same tenant.
    public function mintMissingSigningSecret(): void
    {
        // A stored secret the platform client refuses (too short) is replaced rather than kept, so the shop heals itself.
        if (!$this->hasUsableSigningSecret()) {
            $this->systemConfigService->set(self::SIGNING_SECRET_CONFIG_KEY, AccessKeyHelper::generateSecretAccessKey());
        }

        $this->reset();
    }

    /**
     * Throws this shop's identity away, so the next provisioning mints a new one.
     *
     * Only for a shop that has stopped being the tenant this identity names — a copied database, or
     * one whose address moved. Keeping it there would let this shop sign as the tenant it was
     * copied from.
     */
    public function forgetIdentity(): void
    {
        // Kept until a publish is accepted: the agents platform only moves the tenant to the new address with it, and a
        // failed first publish would otherwise lose it for good.
        if ($this->hasUsableSigningSecret()) {
            $this->systemConfigService->set(self::PREVIOUS_SIGNING_SECRET_CONFIG_KEY, $this->getSigningSecret());
        }
        $this->systemConfigService->set(self::SHOP_ID_CONFIG_KEY, null);
        $this->systemConfigService->set(self::SIGNING_SECRET_CONFIG_KEY, null);
        $this->reset();
    }

    /** @return ?string The signing secret of the identity this shop forgot and has not yet moved its tenant away from */
    public function getPreviousSigningSecret(): ?string
    {
        $previousSigningSecret = $this->readConfigValue(self::PREVIOUS_SIGNING_SECRET_CONFIG_KEY);

        return $previousSigningSecret === '' ? null : $previousSigningSecret;
    }

    public function forgetPreviousSigningSecret(): void
    {
        $this->systemConfigService->set(self::PREVIOUS_SIGNING_SECRET_CONFIG_KEY, null);
        $this->reset();
    }

    public function storeShopId(string $shopId): void
    {
        // Every readiness poll republishes the same answer, so an unchanged id is not rewritten.
        if ($shopId === $this->getShopId()) {
            return;
        }

        $this->systemConfigService->set(self::SHOP_ID_CONFIG_KEY, $shopId);
        $this->reset();
    }

    public function reset(): void
    {
        $this->memoizedValues = [];
    }

    // The one place that decides whether the stored secret satisfies the platform's minimum length.
    public function hasUsableSigningSecret(): bool
    {
        return mb_strlen($this->getSigningSecret()) >= AgentsRequestSigner::MINIMUM_HMAC_SECRET_LENGTH;
    }

    private function readConfigValue(string $configurationKey): string
    {
        if (isset($this->memoizedValues[$configurationKey])) {
            return $this->memoizedValues[$configurationKey];
        }

        $configValue = $this->configValueReader->read($configurationKey);

        // Kept only until the next reset: the identity is stable within one request or message, so repeated reads on hot paths cost no further queries.
        if ($configValue !== '') {
            $this->memoizedValues[$configurationKey] = $configValue;
        }

        return $configValue;
    }
}
