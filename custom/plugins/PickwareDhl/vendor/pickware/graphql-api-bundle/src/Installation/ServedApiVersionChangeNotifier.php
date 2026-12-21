<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Installation;

use Doctrine\DBAL\Connection;
use Pickware\GraphqlApiBundle\Version\SupportedGraphQlApiVersion;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ServedApiVersionChangeNotifier
{
    public const DOCUMENTATION_URL = 'https://pickware.dev/docs';
    public const MESSAGE_SNIPPET_KEY = 'pickware-graphql-api.served-api-version-changed.notification';
    private const NOTIFICATION_STATUS = 'warning';
    private const REQUIRED_PRIVILEGE = 'pickware_graphql_api_token:read';
    private const FALLBACK_LOCALE = 'en-GB';

    /**
     * @param EntityRepository<EntityCollection<Entity>> $notificationRepository
     */
    public function __construct(
        private readonly EntityRepository $notificationRepository,
        private readonly TranslatorInterface&LocaleAwareInterface $translator,
        private readonly Connection $connection,
    ) {}

    public function notify(SupportedGraphQlApiVersion $servedVersion, Context $context): void
    {
        $message = $this->translateIntoSystemLanguage(
            self::MESSAGE_SNIPPET_KEY,
            [
                '%version%' => $servedVersion->value,
                '%documentationUrl%' => self::DOCUMENTATION_URL,
            ],
        );

        $context->scope(Context::SYSTEM_SCOPE, function(Context $systemContext) use ($message): void {
            $this->notificationRepository->create(
                [
                    [
                        'id' => Uuid::randomHex(),
                        'status' => self::NOTIFICATION_STATUS,
                        'message' => $message,
                        'adminOnly' => false,
                        'requiredPrivileges' => [self::REQUIRED_PRIVILEGE],
                    ],
                ],
                $systemContext,
            );
        });
    }

    /**
     * @param array<string, string> $parameters
     */
    private function translateIntoSystemLanguage(string $snippetKey, array $parameters): string
    {
        $previousLocale = $this->translator->getLocale();
        $systemLocale = $this->connection->fetchOne(
            <<<'SQL'
                SELECT `locale`.`code`
                FROM `language`
                INNER JOIN `locale` ON `locale`.`id` = `language`.`locale_id`
                WHERE `language`.`id` = :languageId
                SQL,
            ['languageId' => Uuid::fromHexToBytes(Defaults::LANGUAGE_SYSTEM)],
        );
        $this->translator->setLocale(is_string($systemLocale) ? $systemLocale : self::FALLBACK_LOCALE);
        try {
            $message = $this->translator->trans($snippetKey, $parameters);
            if ($message !== $snippetKey) {
                return $message;
            }
            $this->translator->setLocale(self::FALLBACK_LOCALE);

            return $this->translator->trans($snippetKey, $parameters);
        } finally {
            $this->translator->setLocale($previousLocale);
        }
    }
}
