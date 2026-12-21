<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Subscriber;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\ApiException;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Context\AdminSalesChannelApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Runs before writing through the admin api, except for admins and system processes.
 * Rejects writes that create or change a "zen-code" cms slot, or override one via the slot config of a category,
 * product or landing page, unless the user has the permission "zen.cms_twig_code".
 */
class CodeElementAclSubscriber implements EventSubscriberInterface
{
    public const PRIVILEGE = 'zen.cms_twig_code';

    private const ELEMENT_TYPE = 'zen-code';

    private const SLOT_CONFIG_ENTITIES = ['category_translation', 'product_translation', 'landing_page_translation'];

    public function __construct(
        private readonly Connection $connection
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            PreWriteValidationEvent::class => 'preValidate',
        ];
    }

    public function preValidate(PreWriteValidationEvent $event): void
    {
        if ($this->isWriteAllowed($event->getContext())) {
            return;
        }

        $slotIds = [];

        foreach ($event->getCommands() as $command) {
            $entity = $command->getEntityName();

            if ($entity === 'cms_slot' && ($command->getPayload()['type'] ?? null) === self::ELEMENT_TYPE) {
                throw ApiException::missingPrivileges([self::PRIVILEGE]);
            }

            if ($entity === 'cms_slot_translation' && $command->hasField('config')) {
                $slotIds[] = $command->getPrimaryKey()['cms_slot_id'];
            }

            if (\in_array($entity, self::SLOT_CONFIG_ENTITIES, true) && $command->hasField('slot_config')) {
                $overrides = json_decode((string) ($command->getPayload()['slot_config'] ?? ''), true) ?: [];

                foreach (array_keys($overrides) as $slotId) {
                    if (Uuid::isValid((string) $slotId)) {
                        $slotIds[] = Uuid::fromHexToBytes((string) $slotId);
                    }
                }
            }
        }

        if ($slotIds !== [] && $this->connection->fetchOne(
            'SELECT 1 FROM `cms_slot` WHERE `id` IN (:ids) AND `type` = :type LIMIT 1',
            ['ids' => $slotIds, 'type' => self::ELEMENT_TYPE],
            ['ids' => ArrayParameterType::BINARY]
        )) {
            throw ApiException::missingPrivileges([self::PRIVILEGE]);
        }
    }

    private function isWriteAllowed(Context $context): bool
    {
        $source = $context->getSource();

        if ($source instanceof AdminSalesChannelApiSource) {
            $context = $source->getOriginalContext();
            $source = $context->getSource();
        }

        if ($context->getScope() === Context::SYSTEM_SCOPE || !$source instanceof AdminApiSource || $source->isAdmin()) {
            return true;
        }

        return $source->isAllowed(self::PRIVILEGE);
    }
}
