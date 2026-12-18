<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAr432q883wgvf;

use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Checkout\Customer\Event\CustomerDeletedEvent;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\App\AppEntity;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Webhook\AclPrivilegeCollection;
use Shopware\Core\Framework\Webhook\BusinessEventEncoder;
use Shopware\Core\Framework\Webhook\Hookable;

/**
 * @internal
 */
#[Package('framework')]
class CustomerDeletedHookable implements Hookable
{
    public function __construct(
        private readonly Hookable $inner,
        private readonly CustomerDeletedEvent $event,
        private readonly BusinessEventEncoder $encoder,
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
        $payload['customer'] = $this->encoder->encodeData(['customer' => $this->event->getCustomer()], [])['customer'];

        return $payload;
    }

    public function isAllowed(string $appId, AclPrivilegeCollection $permissions): bool
    {
        return $this->inner->isAllowed($appId, $permissions)
            && $permissions->isAllowed(CustomerDefinition::ENTITY_NAME, AclRoleDefinition::PRIVILEGE_READ);
    }
}
