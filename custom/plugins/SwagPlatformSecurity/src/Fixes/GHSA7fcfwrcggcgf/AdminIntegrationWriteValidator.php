<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA7fcfwrcggcgf;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\CascadeDeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\SetNullOnDeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * A non-admin Admin API caller may not change or delete an admin integration. Enforced on the DAL write,
 * so the dedicated integration routes, the generic CRUD routes and the Sync API are all covered.
 */
#[Package('framework')]
class AdminIntegrationWriteValidator implements EventSubscriberInterface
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
        $source = $event->getContext()->getSource();

        // no system scope exemption, the integration routes of Shopware before 6.7.13.1 write in system scope
        if (!$source instanceof AdminApiSource || $source->isAdmin()) {
            return;
        }

        $ids = [];
        foreach ($event->getCommands() as $command) {
            // cascade deletes and set-null updates are side effects of deleting a related entity, not caller writes
            if ($command instanceof CascadeDeleteCommand || $command instanceof SetNullOnDeleteCommand) {
                continue;
            }

            if ($command->getEntityName() === IntegrationDefinition::ENTITY_NAME) {
                $ids[] = $command->getPrimaryKey()['id'];
            }
        }

        if ($ids === []) {
            return;
        }

        // only an admin may change or delete an admin integration
        $adminIds = $this->connection->fetchFirstColumn(
            'SELECT id FROM integration WHERE id IN (:ids) AND admin = 1',
            ['ids' => $ids],
            ['ids' => ArrayParameterType::BINARY]
        );

        if ($adminIds !== []) {
            throw AdminPrivilegedWriteException::adminIntegrationChangeNotAllowed();
        }
    }
}
