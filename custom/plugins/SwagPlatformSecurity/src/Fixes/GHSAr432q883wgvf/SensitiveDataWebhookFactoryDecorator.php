<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAr432q883wgvf;

use Shopware\Core\Checkout\Customer\Event\CustomerDeletedEvent;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Webhook\BusinessEventEncoder;
use Shopware\Core\Framework\Webhook\Hookable;
use Shopware\Core\Framework\Webhook\Hookable\HookableEventFactory;

/**
 * @internal
 */
#[Package('framework')]
class SensitiveDataWebhookFactoryDecorator extends HookableEventFactory
{
    private const BLOCKED_EVENTS = [
        'user.recovery.request' => true,
        'customer.recovery.request' => true,
        'mail.before.send' => true,
        'mail.after.create.message' => true,
    ];

    private const STRIPPED_PAYLOAD_KEYS = [
        'mail.sent' => ['contents'],
        'checkout.customer.login' => ['contextToken'],
        'checkout.customer.double_opt_in_registration' => ['confirmUrl'],
        'checkout.customer.double_opt_in_guest_order' => ['confirmUrl'],
        'newsletter.register' => ['url'],
    ];

    public function __construct(
        private readonly HookableEventFactory $inner,
        private readonly BusinessEventEncoder $encoder,
    ) {
    }

    /**
     * @return Hookable[]
     */
    public function createHookablesFor(object $event): array
    {
        $hookables = [];

        foreach ($this->inner->createHookablesFor($event) as $hookable) {
            $name = $hookable->getName();

            if (isset(self::BLOCKED_EVENTS[$name])) {
                continue;
            }

            if (isset(self::STRIPPED_PAYLOAD_KEYS[$name])) {
                $hookables[] = new PayloadStrippingHookable($hookable, self::STRIPPED_PAYLOAD_KEYS[$name]);

                continue;
            }

            if ($event instanceof CustomerDeletedEvent) {
                $hookables[] = new CustomerDeletedHookable($hookable, $event, $this->encoder);

                continue;
            }

            $hookables[] = $hookable;
        }

        return $hookables;
    }
}
