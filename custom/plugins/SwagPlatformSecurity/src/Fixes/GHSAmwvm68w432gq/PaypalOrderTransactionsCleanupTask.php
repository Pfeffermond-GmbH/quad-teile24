<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmwvm68w432gq;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class PaypalOrderTransactionsCleanupTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'swag_security.paypal_order_transactions_cleanup';
    }

    public static function getDefaultInterval(): int
    {
        return 86400;
    }
}
