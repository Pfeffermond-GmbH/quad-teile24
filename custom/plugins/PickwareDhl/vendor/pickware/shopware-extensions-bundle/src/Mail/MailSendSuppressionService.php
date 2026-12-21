<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Mail;

use Closure;
use Shopware\Core\Content\Flow\Dispatching\Action\SendMailAction;
use Shopware\Core\Content\MailTemplate\Subscriber\MailSendSubscriberConfig;
use Shopware\Core\Framework\Context;

class MailSendSuppressionService
{
    private bool $mailDeliveryDisabled = false;

    public function isMailDeliveryDisabled(): bool
    {
        return $this->mailDeliveryDisabled;
    }

    /**
     * Temporarily suppresses outgoing mail for the duration of the closure.
     *
     * Two suppression channels are armed:
     *
     * 1. `SendMailAction::MAIL_CONFIG_EXTENSION` is added to the supplied {@see Context}. This is best-effort —
     *    Shopware sometimes creates a new context for the mail flow and does not copy extensions over, in which
     *    case this channel does nothing.
     * 2. The in-memory `mailDeliveryDisabled` flag on this service is set. {@see SystemConfigServiceDecorator}
     *    reads it whenever Shopware queries `core.mailerSettings.disableDelivery`, which is the channel that
     *    survives the new-context behavior described above.
     *
     * Channel 2 only takes effect when the decorator is registered in the DI container — i.e. when
     * `PickwareShopwareExtensionsBundle` was loaded as a Symfony bundle during kernel boot. During the very
     * first `bin/console plugin:install Pickware --activate` (where Pickware is not yet active and its
     * `getAdditionalBundles()` chain has not run), the decorator is absent and this call falls back to the
     * best-effort context-extension channel. The flag is intentionally kept in memory — never persisted via
     * SystemConfigService — so this fallback path does not leave stale `system_config` rows behind.
     *
     * @template TReturn
     * @param Closure(): TReturn $closure
     * @return TReturn
     */
    public function runWithMailSendDisabled(Closure $closure, Context $context)
    {
        $originalMailConfigExtension = $context->getExtension(SendMailAction::MAIL_CONFIG_EXTENSION);
        $context->addExtension(SendMailAction::MAIL_CONFIG_EXTENSION, new MailSendSubscriberConfig(true));

        $originalMailDeliveryDisabled = $this->mailDeliveryDisabled;
        $this->mailDeliveryDisabled = true;

        try {
            return $closure();
        } finally {
            $this->mailDeliveryDisabled = $originalMailDeliveryDisabled;
            $context->removeExtension(SendMailAction::MAIL_CONFIG_EXTENSION);
            if ($originalMailConfigExtension !== null) {
                $context->addExtension(SendMailAction::MAIL_CONFIG_EXTENSION, $originalMailConfigExtension);
            }
        }
    }
}
