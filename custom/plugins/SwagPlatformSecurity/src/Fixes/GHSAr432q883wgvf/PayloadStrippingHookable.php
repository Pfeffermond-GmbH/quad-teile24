<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAr432q883wgvf;

use Shopware\Core\Framework\App\AppEntity;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Webhook\AclPrivilegeCollection;
use Shopware\Core\Framework\Webhook\Hookable;

/**
 * @internal
 */
#[Package('framework')]
class PayloadStrippingHookable implements Hookable
{
    /**
     * @param list<string> $strippedKeys
     */
    public function __construct(
        private readonly Hookable $inner,
        private readonly array $strippedKeys,
    ) {
    }

    public function getName(): string
    {
        return $this->inner->getName();
    }

    /**
     * @return array<mixed>
     */
    public function getWebhookPayload(?AppEntity $app = null): array
    {
        $payload = $this->inner->getWebhookPayload($app);

        foreach ($this->strippedKeys as $key) {
            unset($payload[$key]);
        }

        return $payload;
    }

    public function isAllowed(string $appId, AclPrivilegeCollection $permissions): bool
    {
        return $this->inner->isAllowed($appId, $permissions);
    }
}
