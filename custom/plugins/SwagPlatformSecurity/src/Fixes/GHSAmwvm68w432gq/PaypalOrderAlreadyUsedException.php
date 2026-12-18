<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAmwvm68w432gq;

use Shopware\Core\Framework\HttpException;
use Symfony\Component\HttpFoundation\Response;

class PaypalOrderAlreadyUsedException extends HttpException
{
    public function __construct()
    {
        parent::__construct(Response::HTTP_BAD_REQUEST, 'PAYPAL_ORDER_ALREADY_USED', 'The PayPal Order ID has already been used for another order.');
    }
}
