<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmwvm68w432gq;

use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: PaypalOrderTransactionsCleanupTask::class)]
class PaypalOrderTransactionsCleanupTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        EntityRepository $scheduledTaskRepository,
        private readonly Connection $connection,
        private readonly ClockInterface $clock,
        LoggerInterface $exceptionLogger,
    ) {
        parent::__construct($scheduledTaskRepository, $exceptionLogger);
    }

    public function run(): void
    {
        $this->connection->executeStatement(
            'DELETE FROM swag_paypal_order_transactions WHERE created_at < :retentionDate',
            ['retentionDate' => $this->clock->now()->modify('-14 days')->format(Defaults::STORAGE_DATE_TIME_FORMAT)],
        );
    }
}
