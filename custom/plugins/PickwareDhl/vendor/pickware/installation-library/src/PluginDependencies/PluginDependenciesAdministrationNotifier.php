<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary\PluginDependencies;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Event\AdminInfoConfigEvent;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\PlatformRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Throwable;

class PluginDependenciesAdministrationNotifier implements EventSubscriberInterface
{
    /**
     * @param array<string, string> $messagesByLocale empty when the plugin runs, which removes an earlier notification
     */
    public function __construct(
        private readonly Connection $db,
        private readonly RequestStack $requestStack,
        private readonly string $notificationId,
        private readonly array $messagesByLocale,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [AdminInfoConfigEvent::class => 'notifyAdministration'];
    }

    public function notifyAdministration(): void
    {
        try {
            $this->updateNotification();
        } catch (Throwable) {
            // A missing growl is cheaper than an Administration that does not load.
            return;
        }
    }

    private function updateNotification(): void
    {
        if (count($this->messagesByLocale) === 0) {
            $this->db->executeStatement(
                'DELETE FROM `notification` WHERE `id` = :id',
                ['id' => Uuid::fromHexToBytes($this->notificationId)],
            );

            return;
        }

        // Re-dating the one notification makes the Administration show it as a growl again on every load.
        $this->db->executeStatement(
            <<<SQL
                INSERT INTO `notification` (`id`, `status`, `message`, `admin_only`, `required_privileges`, `created_at`)
                VALUES (:id, 'warning', :message, 1, '[]', UTC_TIMESTAMP(3))
                ON DUPLICATE KEY UPDATE `message` = VALUES(`message`), `created_at` = VALUES(`created_at`)
                SQL,
            [
                'id' => Uuid::fromHexToBytes($this->notificationId),
                'message' => $this->messagesByLocale[$this->findAdministrationLocale() ?? 'en-GB'] ?? $this->messagesByLocale['en-GB'],
            ],
        );
    }

    private function findAdministrationLocale(): ?string
    {
        $context = $this->requestStack->getCurrentRequest()?->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        if (!($context instanceof Context) || !($context->getSource() instanceof AdminApiSource)) {
            return null;
        }
        $userId = $context->getSource()->getUserId();
        if ($userId === null) {
            return null;
        }

        $locale = $this->db->fetchOne(
            'SELECT `locale`.`code` FROM `user` INNER JOIN `locale` ON `locale`.`id` = `user`.`locale_id` WHERE `user`.`id` = :userId',
            ['userId' => Uuid::fromHexToBytes($userId)],
        );

        return $locale === false ? null : $locale;
    }
}
