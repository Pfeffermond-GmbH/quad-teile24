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

use Shopware\Core\Content\MailTemplate\Service\Event\MailBeforeValidateEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class MailRecipientDenylistSubscriber implements EventSubscriberInterface
{
    public const DENYLISTED_MAIL_ADDRESSES = [
        'support@pickware.de',
    ];

    public static function getSubscribedEvents(): array
    {
        return [MailBeforeValidateEvent::class => 'onMailBeforeValidate'];
    }

    public function onMailBeforeValidate(MailBeforeValidateEvent $event): void
    {
        $data = $event->getData();
        $recipients = $data['recipients'] ?? [];

        $filteredRecipients = array_filter(
            $recipients,
            fn(string $email) => !in_array(mb_strtolower($email), self::DENYLISTED_MAIL_ADDRESSES, true),
            ARRAY_FILTER_USE_KEY,
        );

        if ($filteredRecipients === $recipients) {
            return;
        }

        $event->addData('recipients', $filteredRecipients);
    }
}
