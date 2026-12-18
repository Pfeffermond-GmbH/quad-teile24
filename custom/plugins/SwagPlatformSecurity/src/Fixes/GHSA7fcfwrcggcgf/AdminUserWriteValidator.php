<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA7fcfwrcggcgf;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\CascadeDeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\InsertCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\SetNullOnDeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\UpdateCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\WriteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\User\Aggregate\UserAccessKey\UserAccessKeyDefinition;
use Shopware\Core\System\User\UserDefinition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * A non-admin Admin API caller may change or delete only their own user and access keys. Enforced on
 * the DAL write, so the dedicated user routes, the generic CRUD routes and the Sync API are all covered.
 */
#[Package('framework')]
class AdminUserWriteValidator implements EventSubscriberInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            PreWriteValidationEvent::class => 'preValidate',
        ];
    }

    public function preValidate(PreWriteValidationEvent $event): void
    {
        // the user of an access key can't be changed by anyone, like the immutable `user_access_key.user_id` of 6.7.7 and later
        $this->validateAccessKeyUserIsUnchanged($event);

        $source = $event->getContext()->getSource();

        // no system scope exemption, the user and access key routes write in system scope
        if (!$source instanceof AdminApiSource || $source->isAdmin()) {
            return;
        }

        // integrations have no user, so a non-admin integration may not change any user or access key
        $callerId = $source->getUserId() !== null && $source->getIntegrationId() === null ? Uuid::fromHexToBytes($source->getUserId()) : null;

        $this->validateUsers($event, $callerId);
        $this->validateAccessKeys($event, $callerId);
    }

    /**
     * The user of an existing access key can't be changed.
     */
    private function validateAccessKeyUserIsUnchanged(PreWriteValidationEvent $event): void
    {
        $newUserIds = [];
        foreach ($this->getExplicitCommandsForEntity($event, UserAccessKeyDefinition::ENTITY_NAME) as $command) {
            if ($command instanceof UpdateCommand && isset($command->getPayload()['user_id'])) {
                $newUserIds[$command->getPrimaryKey()['id']] = $command->getPayload()['user_id'];
            }
        }

        if ($newUserIds === []) {
            return;
        }

        $currentUserIds = $this->connection->fetchAllKeyValue(
            'SELECT id, user_id FROM user_access_key WHERE id IN (:keyIds)',
            ['keyIds' => array_keys($newUserIds)],
            ['keyIds' => ArrayParameterType::BINARY]
        );

        foreach ($newUserIds as $keyId => $newUserId) {
            if (($currentUserIds[$keyId] ?? $newUserId) === $newUserId) {
                continue;
            }

            throw AdminPrivilegedWriteException::accessKeyUserNotChangeable();
        }
    }

    /**
     * A non-admin may only change or delete their own user.
     */
    private function validateUsers(PreWriteValidationEvent $event, ?string $callerId): void
    {
        $userIds = [];
        foreach ($this->getExplicitCommandsForEntity($event, UserDefinition::ENTITY_NAME) as $command) {
            $userIds[] = $command->getPrimaryKey()['id'];
        }

        if ($userIds === []) {
            return;
        }

        // only existing users count, creating a new user is not restricted here
        $existingUserIds = $this->connection->fetchFirstColumn(
            'SELECT id FROM `user` WHERE id IN (:userIds)',
            ['userIds' => $userIds],
            ['userIds' => ArrayParameterType::BINARY]
        );

        if (array_diff($existingUserIds, [$callerId]) !== []) {
            throw AdminPrivilegedWriteException::userChangeNotAllowed();
        }
    }

    /**
     * A non-admin may only create, change or delete their own access keys.
     */
    private function validateAccessKeys(PreWriteValidationEvent $event, ?string $callerId): void
    {
        $ownerIds = [];
        $existingKeyIds = [];
        foreach ($this->getExplicitCommandsForEntity($event, UserAccessKeyDefinition::ENTITY_NAME) as $command) {
            if (!$command instanceof InsertCommand) {
                $existingKeyIds[] = $command->getPrimaryKey()['id'];
            }

            if (isset($command->getPayload()['user_id'])) {
                $ownerIds[] = $command->getPayload()['user_id'];
            }
        }

        if ($existingKeyIds !== []) {
            // existing keys: the users they belong to
            $ownerIds = [...$ownerIds, ...$this->connection->fetchFirstColumn(
                'SELECT user_id FROM user_access_key WHERE id IN (:keyIds)',
                ['keyIds' => $existingKeyIds],
                ['keyIds' => ArrayParameterType::BINARY]
            )];
        }

        if (array_diff($ownerIds, [$callerId]) !== []) {
            throw AdminPrivilegedWriteException::userChangeNotAllowed();
        }
    }

    /**
     * Core's `getExplicitCommandsForEntity()` doesn't exist in every supported version.
     * Cascade deletes and set-null updates are side effects of deleting a related entity, not caller writes.
     *
     * @return list<WriteCommand>
     */
    private function getExplicitCommandsForEntity(PreWriteValidationEvent $event, string $entityName): array
    {
        $commands = [];
        foreach ($event->getCommands() as $command) {
            if ($command->getEntityName() !== $entityName || $command instanceof CascadeDeleteCommand || $command instanceof SetNullOnDeleteCommand) {
                continue;
            }

            $commands[] = $command;
        }

        return $commands;
    }
}
